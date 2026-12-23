<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * What the reader of the table asked for. Built from the query string:
 * anything missing or meaningless is left as "no filter". The institution
 * the table is limited to is not here (see ProjectTable::search).
 */
final class ProjectFilters
{
    public const SCOPES = ['national' => 'National', 'international' => 'International'];
    public const STATES = [
        'draft' => 'Brouillon', 'preparation' => 'En préparation', 'submitted' => 'Soumis',
        'evaluation' => 'En évaluation', 'accepted' => 'Accepté', 'refused' => 'Refusé',
    ];
    public const DECISIONS = ['accepted' => 'Accepté', 'refused' => 'Refusé'];
    /** The dates the period can apply to. */
    public const DATES = ['created' => 'de création', 'submitted' => 'de soumission', 'decided' => 'de décision'];

    private function __construct(
        public readonly string $q,
        public readonly ?int $typeId,
        public readonly ?int $programId,
        public readonly ?int $regionId,
        public readonly ?int $institutionId,
        public readonly ?string $scope,
        public readonly ?string $state,
        public readonly ?string $decision,
        public readonly string $date,
        public readonly ?string $from,
        public readonly ?string $to,
        public readonly bool $previousYears,
        public readonly bool $archived,
    ) {
    }

    /** @param array<string, mixed> $query the request's query string */
    public static function fromQuery(array $query): self
    {
        $text = fn(string $key): string => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $id = fn(string $key): ?int => ctype_digit($text($key)) ? (int) $text($key) : null;
        $choice = fn(string $key, array $allowed): ?string => isset($allowed[$text($key)]) ? $text($key) : null;
        $day = function (string $key) use ($text): ?string {
            $value = $text($key);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
        };

        return new self(
            mb_substr($text('q'), 0, 100),
            $id('type'), $id('program'), $id('region'), $id('institution'),
            $choice('scope', self::SCOPES), $choice('state', self::STATES), $choice('decision', self::DECISIONS),
            $choice('date', self::DATES) ?? 'created', $day('from'), $day('to'),
            $text('previous') === '1', $text('archived') === '1',
        );
    }

    /** The same filters without the institution and region, for a reader locked to one institution. */
    public function withoutPlaces(): self
    {
        return new self(
            $this->q, $this->typeId, $this->programId, null, null,
            $this->scope, $this->state, $this->decision, $this->date, $this->from, $this->to,
            $this->previousYears, $this->archived,
        );
    }

    /**
     * The filters in use, as query-string parameters (for the form and the page links).
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [
            'q' => $this->q, 'type' => $this->typeId, 'program' => $this->programId,
            'region' => $this->regionId, 'institution' => $this->institutionId,
            'scope' => $this->scope, 'state' => $this->state, 'decision' => $this->decision,
            'date' => $this->date === 'created' ? null : $this->date, 'from' => $this->from, 'to' => $this->to,
            'previous' => $this->previousYears ? '1' : null, 'archived' => $this->archived ? '1' : null,
        ];
        return array_map('strval', array_filter($query, fn($value) => $value !== null && $value !== ''));
    }
}
