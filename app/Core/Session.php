<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Wraps the session array. In production it is $_SESSION (by reference, so
 * every change is saved by PHP); in tests it is a plain array.
 */
final class Session
{
    private array $data;

    public function __construct(array &$data)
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
}
