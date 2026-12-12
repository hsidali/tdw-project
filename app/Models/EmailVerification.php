<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateInterval;
use DateTimeImmutable;

/**
 * Email confirmation tokens (table `email_verification`). A token is 32
 * random bytes sent by email; only its SHA-256 hash is stored. It is valid
 * for 24 hours and works once.
 */
final class EmailVerification extends Model
{
    public const LIFETIME = 'PT24H';

    /** Stores a new token for the account and returns it in clear, to be emailed. */
    public function issue(int $accountId, DateTimeImmutable $now): string
    {
        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare(
            'INSERT INTO `email_verification` (`account_id`, `token_hash`, `expires_at`) VALUES (?, ?, ?)'
        );
        $stmt->execute([
            $accountId,
            self::hash($token),
            $now->add(new DateInterval(self::LIFETIME))->format('Y-m-d H:i:s'),
        ]);
        return $token;
    }

    /**
     * Uses the token. Returns the account's id, or the reason the link
     * can't be used: 'unknown', 'used' or 'expired'. A token valid at the
     * very moment it expires still works.
     */
    public function redeem(string $token, DateTimeImmutable $now): int|string
    {
        $stmt = $this->db->prepare(
            'SELECT `id`, `account_id`, `expires_at`, `used_at` FROM `email_verification` WHERE `token_hash` = ? FOR UPDATE'
        );
        $stmt->execute([self::hash($token)]);
        $row = $stmt->fetch();

        if ($row === false) {
            return 'unknown';
        }
        if ($row['used_at'] !== null) {
            return 'used';
        }
        if ($now->format('Y-m-d H:i:s') > $row['expires_at']) {
            return 'expired';
        }
        $stmt = $this->db->prepare('UPDATE `email_verification` SET `used_at` = ? WHERE `id` = ?');
        $stmt->execute([$now->format('Y-m-d H:i:s'), $row['id']]);
        return (int) $row['account_id'];
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
