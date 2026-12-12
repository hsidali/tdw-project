<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateInterval;
use DateTimeImmutable;

/** Accounts (table `account`): logins, roles and account statuses. */
final class Account extends Model
{
    /** The roles' names as shown in the interface. */
    public const ROLE_LABELS = [
        'holder'     => 'Porteur',
        'manager'    => 'Gestionnaire',
        'ministry'   => 'Ministère',
        'admin'      => 'Administrateur',
        'superadmin' => 'Superadministrateur',
    ];

    /** The role's name as shown in the interface. */
    public static function roleLabel(string $role): string
    {
        return self::ROLE_LABELS[$role] ?? $role;
    }

    /**
     * Compared against when the username is unknown, so a wrong username
     * takes as long to refuse as a wrong password (timing reveals nothing).
     */
    private const DUMMY_HASH = '$2y$12$epYiWFCVVVBDcMqiFZWinukUQNpdkYHLXS97SdCmSV2Qm2M6pNQRm';

    /**
     * The account matching these credentials, whatever its status, or null
     * when the username is unknown (or logically deleted) or the password is wrong.
     *
     * @return array{id: int, username: string, role: string, institution_id: ?int, status: string, rejection_reason: ?string}|null
     */
    public function findByCredentials(string $username, string $password): ?array
    {
        $account = $this->findByUsername($username);
        $valid = password_verify($password, $account['password_hash'] ?? self::DUMMY_HASH);
        if ($account === null || !$valid) {
            return null;
        }
        unset($account['password_hash']);
        return $account;
    }

    /** The id of the live account with this username, or null. */
    public function idOfUsername(string $username): ?int
    {
        $account = $this->findByUsername($username);
        return $account === null ? null : $account['id'];
    }

    public function recordLogin(int $id, DateTimeImmutable $at): void
    {
        $stmt = $this->db->prepare('UPDATE `account` SET `last_login_at` = ? WHERE `id` = ?');
        $stmt->execute([$at->format('Y-m-d H:i:s'), $id]);
    }

    /** @return array{id: int, username: string, email: string, full_name: string, phone: ?string, role: string, institution_id: ?int}|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT `id`, `username`, `email`, `full_name`, `phone`, `role`, `institution_id`
             FROM `account` WHERE `id` = ? AND `deleted_at` IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function passwordMatches(int $id, string $password): bool
    {
        $stmt = $this->db->prepare('SELECT `password_hash` FROM `account` WHERE `id` = ? AND `deleted_at` IS NULL');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify($password, $hash);
    }

    /**
     * Checks a profile form. Returns the errors by field name; an empty
     * array means the values can be saved.
     *
     * @return array<string, string>
     */
    public function validateProfile(string $fullName, string $phone, string $newPassword, string $confirmation): array
    {
        $errors = [];
        if ($fullName === '') {
            $errors['full_name'] = 'Le nom complet est obligatoire.';
        } elseif (mb_strlen($fullName) > 255) {
            $errors['full_name'] = 'Le nom complet ne doit pas dépasser 255 caractères.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9 .()-]{6,32}$/', $phone)) {
            $errors['phone'] = 'Numéro de téléphone invalide (chiffres, espaces, + . - ( ) ; 6 à 32 caractères).';
        }
        if ($newPassword !== '') {
            if (strlen($newPassword) < 8) {
                $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            } elseif ($newPassword !== $confirmation) {
                $errors['new_password_confirm'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
            }
        }
        return $errors;
    }

    /**
     * Saves the name, the phone and, if one is given, a new password.
     * Records the change in the audit log (the password only as "changed").
     * Values must have passed validateProfile(). Returns false when nothing changed.
     */
    public function updateProfile(int $id, string $fullName, ?string $phone, ?string $newPassword, AuditLog $audit): bool
    {
        $current = $this->find($id);
        $old = [];
        $new = [];
        foreach (['full_name' => $fullName, 'phone' => $phone] as $field => $value) {
            if ($current[$field] !== $value) {
                $old[$field] = $current[$field];
                $new[$field] = $value;
            }
        }
        if ($newPassword !== null) {
            $new['password'] = 'changed';
        }
        if ($new === []) {
            return false;
        }

        $this->transaction(function () use ($id, $fullName, $phone, $newPassword, $old, $new, $audit): void {
            $stmt = $this->db->prepare('UPDATE `account` SET `full_name` = ?, `phone` = ? WHERE `id` = ?');
            $stmt->execute([$fullName, $phone, $id]);
            if ($newPassword !== null) {
                $stmt = $this->db->prepare('UPDATE `account` SET `password_hash` = ? WHERE `id` = ?');
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
            }
            $audit->record('update', 'account', $id, $old === [] ? null : $old, $new);
        });
        return true;
    }

    // ---------------------------------------------------------------
    // Sign-up, email confirmation and cleanup
    // ---------------------------------------------------------------

    /**
     * Checks a sign-up form. Returns the errors by field name; an empty
     * array means the visitor can be registered. A username or email is
     * "taken" even by a logically deleted account, as the unique keys say.
     *
     * @return array<string, string>
     */
    public function validateSignUp(string $username, string $email, string $fullName, string $password, string $institutionId): array
    {
        $errors = [];
        if ($username === '') {
            $errors['username'] = 'Le nom d\'utilisateur est obligatoire.';
        } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors['username'] = 'Le nom d\'utilisateur doit avoir 3 à 50 caractères : lettres, chiffres, point, tiret et tiret bas.';
        } elseif ($this->exists('username', $username)) {
            $errors['username'] = 'Ce nom d\'utilisateur est déjà pris.';
        }

        if ($email === '' || mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->exists('email', self::normalizeEmail($email))) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($fullName === '') {
            $errors['full_name'] = 'Le nom complet est obligatoire.';
        } elseif (mb_strlen($fullName) > 255) {
            $errors['full_name'] = 'Le nom complet ne doit pas dépasser 255 caractères.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password === $username) {
            $errors['password'] = 'Le mot de passe ne doit pas être identique au nom d\'utilisateur.';
        }

        if (!ctype_digit($institutionId) || !(new Institution($this->db))->isSelectable((int) $institutionId)) {
            $errors['institution_id'] = 'Choisissez votre établissement.';
        }
        return $errors;
    }

    /**
     * Creates a holder account waiting for its email confirmation, then
     * hands the clear token to $deliver, which emails the link. If
     * delivery fails the account is not created. Values must have passed
     * validateSignUp(). Returns the new account's id.
     *
     * @param callable(string): void $deliver
     */
    public function registerHolder(
        string $username, string $email, string $fullName, string $password, int $institutionId,
        DateTimeImmutable $now, AuditLog $audit, callable $deliver,
    ): int {
        $email = self::normalizeEmail($email);
        return $this->transaction(function () use ($username, $email, $fullName, $password, $institutionId, $now, $audit, $deliver): int {
            $stmt = $this->db->prepare(
                "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`, `created_at`)
                 VALUES (?, ?, ?, ?, 'holder', ?, 'pending_email', ?)"
            );
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $fullName, $institutionId, $now->format('Y-m-d H:i:s')]);
            $id = (int) $this->db->lastInsertId();

            $token = (new EmailVerification($this->db))->issue($id, $now);
            $audit->record('create', 'account', $id, null, [
                'username' => $username, 'email' => $email, 'role' => 'holder',
                'institution_id' => $institutionId, 'status' => 'pending_email',
            ]);
            $deliver($token);
            return $id;
        });
    }

    /**
     * Uses an email confirmation token. On success the account becomes
     * `active`, or `pending_manager` when its institution validates new
     * accounts itself.
     *
     * @return array{status: string}|array{error: string} The new status, or the error: 'unknown', 'used' or 'expired'.
     */
    public function confirmEmail(string $token, DateTimeImmutable $now, AuditLog $audit): array
    {
        return $this->transaction(function () use ($token, $now, $audit): array {
            $accountId = (new EmailVerification($this->db))->redeem($token, $now);
            if (is_string($accountId)) {
                return ['error' => $accountId];
            }

            $stmt = $this->db->prepare(
                'SELECT a.`status`, i.`validation_mode` FROM `account` a
                 JOIN `institution` i ON i.`id` = a.`institution_id` WHERE a.`id` = ? FOR UPDATE'
            );
            $stmt->execute([$accountId]);
            $account = $stmt->fetch();
            if ($account === false || $account['status'] !== 'pending_email') {
                return ['error' => 'used'];
            }

            $status = $account['validation_mode'] === 'auto' ? 'active' : 'pending_manager';
            $stmt = $this->db->prepare('UPDATE `account` SET `status` = ?, `email_verified_at` = ? WHERE `id` = ?');
            $stmt->execute([$status, $now->format('Y-m-d H:i:s'), $accountId]);
            $audit->record('confirm_email', 'account', $accountId, ['status' => 'pending_email'], ['status' => $status]);
            return ['status' => $status];
        });
    }

    /**
     * Physically deletes the accounts still `pending_email` more than 24
     * hours after their creation (their tokens go with them), and writes one
     * audit entry per account. This is the only physical delete of the
     * platform. The delete is a single statement on the (status, created_at) index.
     *
     * @return int How many accounts were deleted.
     */
    public function deleteUnconfirmed(DateTimeImmutable $now, AuditLog $audit): int
    {
        $cutoff = $now->sub(new DateInterval(EmailVerification::LIFETIME))->format('Y-m-d H:i:s');
        return $this->transaction(function () use ($cutoff, $audit): int {
            $stmt = $this->db->prepare(
                "SELECT `id`, `username`, `email`, `created_at` FROM `account`
                 WHERE `status` = 'pending_email' AND `created_at` < ? FOR UPDATE"
            );
            $stmt->execute([$cutoff]);
            $stale = $stmt->fetchAll();
            if ($stale === []) {
                return 0;
            }

            $stmt = $this->db->prepare("DELETE FROM `account` WHERE `status` = 'pending_email' AND `created_at` < ?");
            $stmt->execute([$cutoff]);
            foreach ($stale as $account) {
                $audit->record('delete_unconfirmed', 'account', (int) $account['id'], [
                    'username' => $account['username'], 'email' => $account['email'], 'created_at' => $account['created_at'],
                ]);
            }
            return count($stale);
        });
    }

    private static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function exists(string $column, string $value): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM `account` WHERE `$column` = ?");
        $stmt->execute([$value]);
        return $stmt->fetchColumn() !== false;
    }

    private function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT `id`, `username`, `password_hash`, `role`, `institution_id`, `status`, `rejection_reason`
             FROM `account` WHERE `username` = ? AND `deleted_at` IS NULL'
        );
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }
}
