<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Protection against cross-site request forgery. Each session gets one
 * random token; every form that changes data sends it back in the field
 * "csrf_token", and the application refuses a POST whose token differs.
 */
final class Csrf
{
    public const FIELD = 'csrf_token';

    public static function token(Session $session): string
    {
        $token = $session->get(self::FIELD);
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $session->set(self::FIELD, $token);
        }
        return $token;
    }

    public static function isValid(Session $session, ?string $sent): bool
    {
        $token = $session->get(self::FIELD);
        // hash_equals compares in constant time, so timing reveals nothing.
        return is_string($token) && is_string($sent) && hash_equals($token, $sent);
    }
}
