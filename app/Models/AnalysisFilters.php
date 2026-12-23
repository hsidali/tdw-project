<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\QueryString;

/**
 * What the reader of an analysis asked for: the same choices for its charts
 * and its lists. The country (of the partner) is only offered by the partner
 * analysis, the causes only by the failure analysis. The institution an
 * account is limited to is not here (see AnalysisModel).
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
        public readonly ?int $countryId,
    ) {
    }

    /** @param array<string, mixed> $query the request's query string */
    public static function fromQuery(array $query): self
    {
        $asked = new QueryString($query);
        return new self(
            $asked->id('program'), $asked->id('region'), $asked->id('institution'), $asked->day('from'), $asked->day('to'),
            $asked->choice('causes', self::CAUSES) === 'primary',
            $asked->id('country'),
        );
    }

    /** The same filters without the institution and region, for a reader locked to one institution. */
    public function withoutPlaces(): self
    {
        return new self($this->programId, null, null, $this->from, $this->to, $this->primaryOnly, $this->countryId);
    }

    /**
     * The filters in use, as query-string parameters (for the form and the links).
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [
            'country' => $this->countryId,
            'program' => $this->programId, 'region' => $this->regionId, 'institution' => $this->institutionId,
            'from' => $this->from, 'to' => $this->to, 'causes' => $this->primaryOnly ? 'primary' : null,
        ];
        return array_map('strval', array_filter($query, fn($value) => $value !== null));
    }
}
