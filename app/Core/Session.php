<?php
declare(strict_types=1);

namespace App\Core;

use Closure;

/**
 * Wraps the session array. In production it is $_SESSION (by reference, so
 * every change is saved by PHP); in tests it is a plain array.
 */
final class Session
{
    private array $data;

    /**
     * @param Closure|null $regenerateId Gives the session a new ID. Production
     *     passes session_regenerate_id(); tests pass a closure that counts calls.
     */
    public function __construct(array &$data, private ?Closure $regenerateId = null)
    {
        $this->data = &$data;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    /** Empties the session (logout). */
    public function clear(): void
    {
        $this->data = [];
    }

    /**
     * Gives the session a new ID and drops the old one. Called whenever the
     * logged-in account changes, so an ID planted before login (session
     * fixation) is worth nothing afterwards.
     */
    public function regenerateId(): void
    {
        if ($this->regenerateId !== null) {
            ($this->regenerateId)();
        }
    }

    /** A one-time message shown on the next page (for example "Profil enregistré."). */
    public function flash(string $message): void
    {
        $this->data['flash'] = $message;
    }

    /** The flash message, removed so it is shown only once. */
    public function pullFlash(): ?string
    {
        $message = $this->data['flash'] ?? null;
        unset($this->data['flash']);
        return is_string($message) ? $message : null;
    }
}
