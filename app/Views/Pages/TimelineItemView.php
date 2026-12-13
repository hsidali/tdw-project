<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Ui\StatusPillView;

/** One event of a project's history: the day it happened, what it was, and who entered it and when. */
final class TimelineItemView extends View
{
    /** @param array<string, mixed> $row a row of StatusHistory::forProject() */
    public function __construct(private array $row)
    {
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
            'date'     => $r['event_date'],
            'what'     => ['create' => 'Projet créé :', 'cancel_declaration' => 'Déclaration annulée :', 'archive' => 'Projet archivé :', 'unarchive' => 'Projet désarchivé :'][$r['action']] ?? 'Déclaré :',
            'state'    => new StatusPillView($r['to_status']),
            'recorded' => $r['recorded_at'],
            'author'   => $r['author'],
            'comment'  => $r['comment'],
        ]);
    }
}
