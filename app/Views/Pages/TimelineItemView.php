<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Views\Components\Ui\StatusPillView;

/** One event of a project's or an intention's history: the day it happened, what it was, and who entered it and when. */
final class TimelineItemView extends View
{
    /** @param array<string, mixed> $row a row of StatusHistory::forProject() or forIntention() */
    public function __construct(private array $row, private bool $intention = false)
    {
    }

    private function label(string $action): string
    {
        $subject = $this->intention ? 'Intention' : 'Projet';
        return [
            'create' => $this->intention ? 'Intention déclarée :' : 'Projet créé :',
            'cancel_declaration' => 'Déclaration annulée :',
            'archive' => "$subject archivé :",
            'unarchive' => "$subject désarchivé :",
            'convert' => 'Convertie en projet :',
            'abandon' => 'Abandonnée :',
            'correction' => 'Corrigé :',
        ][$action] ?? 'Déclaré :';
    }

    public function render(): string
    {
        $r = $this->row;
        return $this->fill(<<<'HTML'
<li class="mb-3">
    <strong>{{date}}</strong> {{what}} {{state}}
    <div class="small text-body-secondary">Enregistré le {{recorded}} par {{author}}</div>
    <div>{{comment}}</div>
</li>
HTML, [
            'date'     => new DateView($r['event_date']),
            'what'     => $this->label($r['action']),
            'state'    => new StatusPillView($r['to_status']),
            'recorded' => new DateView($r['recorded_at'], 'd/m/Y H:i'),
            'author'   => $r['author'],
            'comment'  => $r['comment'],
        ]);
    }
}
