<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\QueryString;

/**
 * What the reader of the analysis asked for: the same choices for the charts
 * and the two lists. The institution an account is limited to is not here
 * (see AnalysisModel).
 */
final class AnalysisFilters
{
    /** Which causes are counted: every one recorded, or the primary one of each case. */
    public const CAUSES = ['all' => 'Toutes les causes', 'primary' => 'Causes principales seulement'];

    private function __construct(
        public readonly ?int $programId,
        public readonly ?int $regionId,
        public readonly ?int $institutionId,
        public readonly ?string $from,
        public readonly ?string $to,
        public readonly bool $primaryOnly,
    ) {
    }

    /** @param array<string, mixed> $query the request's query string */
    public static function fromQuery(array $query): self
    {
        $asked = new QueryString($query);
        return new self(
            $asked->id('program'), $asked->id('region'), $asked->id('institution'), $asked->day('from'), $asked->day('to'),
            $asked->choice('causes', self::CAUSES) === 'primary',
        );
    }

    /** The same filters without the institution and region, for a reader locked to one institution. */
    public function withoutPlaces(): self
    {
        return new self($this->programId, null, null, $this->from, $this->to, $this->primaryOnly);
    }

    /**
     * The filters in use, as query-string parameters (for the form and the links).
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [
            'program' => $this->programId, 'region' => $this->regionId, 'institution' => $this->institutionId,
            'from' => $this->from, 'to' => $this->to, 'causes' => $this->primaryOnly ? 'primary' : null,
        ];
        return array_map('strval', array_filter($query, fn($value) => $value !== null));
    }
}
