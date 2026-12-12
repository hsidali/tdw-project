<?php
declare(strict_types=1);

namespace App\Core;

/** Everything the application needs to know about one HTTP request. */
final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly array $query,
        public readonly array $post,
        public readonly array $files,
        public readonly Session $session,
        public readonly string $ip,
    ) {
    }

    /** Built by the front controller from PHP's superglobals. */
    public static function fromGlobals(): self
    {
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $_GET,
            $_POST,
            $_FILES,
            new Session($_SESSION, fn() => session_regenerate_id(true)),
            $_SERVER['REMOTE_ADDR'] ?? '',
        );
    }

    /** A query-string parameter, always a string (or the default). */
    public function query(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? null;
        return is_string($value) ? $value : $default;
    }

    /** A form field, always a string (or the default). */
    public function input(string $key, ?string $default = null): ?string
    {
        $value = $this->post[$key] ?? null;
        return is_string($value) ? $value : $default;
    }

    /** @return array{id: int, username: string, role: string, institution_id: ?int}|null The logged-in account, or null. */
    public function account(): ?array
    {
        return $this->session->get('account');
    }
}
