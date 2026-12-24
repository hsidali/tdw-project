<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/**
 * Where a project is, as a line of five stops: each state it has reached with
 * the day it happened, the current one marked, the others still ahead. A
 * state it skipped has no date.
 */
final class ProjectLineView extends View
{
    private const STOPS = ['draft' => 'Brouillon', 'preparation' => 'En préparation', 'submitted' => 'Soumis', 'evaluation' => 'En évaluation', 'decision' => 'Décision'];

    /** @param array<int, array<string, mixed>> $history rows of StatusHistory::forProject() */
    public function __construct(private string $status, private array $history)
    {
    }

    /** How far a state is on the line, from 0 to 4. */
    public static function position(string $status): int
    {
        return (int) array_search(in_array($status, ['accepted', 'refused'], true) ? 'decision' : $status, array_keys(self::STOPS), true);
    }

    public function render(): string
    {
        // The last day each state was declared: the rows come in the order of the events.
        $days = [];
        foreach ($this->history as $row) {
            if (in_array($row['action'], ['archive', 'unarchive'], true)) {
                continue;
            }
            $days[self::position($row['to_status'])] = $row['event_date'];
        }

        $now = self::position($this->status);
        $stops = [];
        foreach (array_keys(self::STOPS) as $i => $state) {
            $stops[] = new LineStopView(
                $state === 'decision' && $i === $now ? ['accepted' => 'Accepté', 'refused' => 'Refusé'][$this->status] : self::STOPS[$state],
                $state === 'decision' ? $this->status : $state,
                $i <=> $now,
                $i <= $now ? $days[$i] ?? null : null,
            );
        }
        return $this->fill('<div class="route-panel mb-4"><ol class="route" aria-label="Où en est le projet">{{stops}}</ol></div>', ['stops' => $stops]);
    }
}
