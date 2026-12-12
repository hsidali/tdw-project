<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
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
