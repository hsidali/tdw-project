<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * One field of an administration form: how it is labelled, what it accepts,
 * and how its value is shown in a list. The form view draws it, clean()
 * checks what was typed: both follow this one description.
 */
final class Field
{
    /**
     * @param string $name  the column (or setting) it fills
     * @param string $kind  text, textarea, url, number, decimal, date, choice or check
     * @param int|null $min the smallest number accepted (number, decimal)
     * @param int|null $max the longest text accepted, or the largest number
     * @param array<int|string, string> $options value => label, for a choice
     * @param array{0: string, 1: string}|null $pattern a regular expression, and the message when the text does not match
     * @param bool $nullable an empty text is stored as NULL, not ''
     * @param bool $unique   no other record of the table may have this value
     * @param bool $listed   shown as a column of the list
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly string $kind = 'text',
        public readonly bool $required = true,
        public readonly ?int $min = null,
        public readonly ?int $max = null,
        public readonly array $options = [],
        public readonly ?array $pattern = null,
        public readonly ?string $hint = null,
        public readonly bool $nullable = false,
        public readonly bool $unique = false,
        public readonly bool $listed = false,
    ) {
    }

    /**
     * Checks what was typed.
     *
     * @return array{0: string|int|null, 1: string|null} the value to store, and the error (null when it is fine)
     */
    public function clean(string $typed): array
    {
        $typed = trim($typed);
        if ($this->kind === 'check') {
            return [$typed === '1' ? 1 : 0, null];
        }
        if ($typed === '') {
            $isText = in_array($this->kind, ['text', 'textarea', 'url'], true);
            return [$isText && !$this->nullable ? '' : null, $this->required ? 'Ce champ est obligatoire.' : null];
        }
        return match ($this->kind) {
            'number'  => $this->cleanNumber($typed),
            'decimal' => $this->cleanDecimal($typed),
            'date'    => $this->cleanDate($typed),
            'choice'  => isset($this->options[$typed]) ? [ctype_digit($typed) ? (int) $typed : $typed, null] : [null, 'Choisissez une valeur de la liste.'],
            default   => $this->cleanText($typed),
        };
    }

    /** A stored value, as a list shows it. */
    public function show(string|int|null $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        return match ($this->kind) {
            'choice' => $this->options[$value] ?? '—',
            'check'  => (int) $value === 1 ? 'Oui' : 'Non',
            'date'   => (new DateTimeImmutable($value))->format('d/m/Y'),
            default  => (string) $value,
        };
    }

    private function cleanText(string $typed): array
    {
        $error = match (true) {
            $this->max !== null && mb_strlen($typed) > $this->max => "Ce champ ne dépasse pas {$this->max} caractères.",
            $this->kind === 'url' && !preg_match('#^https?://[^\s]+$#i', $typed) => 'L\'adresse commence par http:// ou https://.',
            $this->pattern !== null && !preg_match($this->pattern[0], $typed) => $this->pattern[1],
            default => null,
        };
        return [$typed, $error];
    }

    private function cleanNumber(string $typed): array
    {
        // Nine digits at most: always a valid integer.
        if (!preg_match('/^\d{1,9}$/', $typed) || (int) $typed < $this->min || (int) $typed > $this->max) {
            return [null, "Entrez un nombre entier entre {$this->min} et {$this->max}."];
        }
        return [(int) $typed, null];
    }

    /** Six decimals, written like MySQL gives back a DECIMAL(9,6). */
    private function cleanDecimal(string $typed): array
    {
        $typed = str_replace(',', '.', $typed);
        if (!preg_match('/^-?\d{1,3}(\.\d+)?$/', $typed) || (float) $typed < $this->min || (float) $typed > $this->max) {
            return [null, "Entrez un nombre entre {$this->min} et {$this->max}, par exemple 36.705."];
        }
        return [sprintf('%.6F', round((float) $typed, 6) + 0.0), null];
    }

    private function cleanDate(string $typed): array
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $typed);
        return $date === false || $date->format('Y-m-d') !== $typed ? [null, 'Ce n\'est pas une date valide.'] : [$typed, null];
    }
}
