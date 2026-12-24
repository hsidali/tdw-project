<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Views\Components\Ui\StatusPillView;
use App\Views\Components\Ui\TrackView;

/** One of a holder's projects; it can be edited while it is a draft or in preparation. */
final class ProjectRowView extends View
{
    private const SCOPES = ['national' => 'National', 'international' => 'International'];

    /** @param array<string, mixed> $project one row of Project::ownedBy() */
    public function __construct(private array $project)
    {
    }

    public function render(): string
    {
        $p = $this->project;
        $editable = in_array($p['status'], ['draft', 'preparation'], true);
        return $this->fill(<<<'HTML'
<tr>
    <td><strong>{{title}}</strong></td>
    <td>{{scope}}</td>
    <td>{{type}}</td>
    <td>{{program}}</td>
    <td>{{created}}</td>
    <td>{{state}}{{archived}}{{track}}</td>
    <td><div class="row-actions">{{actions}}</div></td>
</tr>
HTML, [
            'title'    => $p['title'],
            'scope'    => self::SCOPES[$p['scope']] ?? '—',
            'type'     => $p['type_label'] ?? '—',
            'program'  => $p['program_acronym'] ?? '—',
            'created'  => new DateView($p['created_at']),
            'state'    => new StatusPillView($p['status']),
            'track'    => new TrackView($p['status']),
            'archived' => $p['archived_at'] === null ? [] : [' ', new StatusPillView('archived')],
            'actions'  => [new IntentionActionView('link', Url::to('project', 'show', ['id' => $p['id']]), 'Ouvrir', 'btn btn-outline-secondary btn-sm', ''), ' ', $editable ? new IntentionActionView('link', Url::to('project', 'edit', ['id' => $p['id']]), 'Modifier', 'btn btn-outline-primary btn-sm', '') : ''],
        ]);
    }
}
