<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/**
 * Reads the filters of a list or of statistics from a query string. Anything
 * missing or meaningless is null (or an empty text): no filter.
 */
final class QueryString
{
    /** @param array<string, mixed> $query */
    public function __construct(private array $query)
    {
    }

    public function text(string $key): string
    {
        return is_string($this->query[$key] ?? null) ? trim($this->query[$key]) : '';
    }

    public function id(string $key): ?int
    {
        return ctype_digit($this->text($key)) ? (int) $this->text($key) : null;
    }

    /** @param array<string, string> $allowed value => label */
    public function choice(string $key, array $allowed): ?string
    {
        return isset($allowed[$this->text($key)]) ? $this->text($key) : null;
    }

    /** A day that exists, as YYYY-MM-DD. */
    public function day(string $key): ?string
    {
        $value = $this->text($key);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
