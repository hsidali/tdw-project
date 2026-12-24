<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Models\HelpRequest;
use App\Views\Pages\HelpRequestListView;
use App\Views\Components\Ui\StatusPillView;

/** One of a holder's intentions, with the buttons that abandon or archive it. */
final class IntentionRowView extends View
{
    private const SCOPES = ['national' => 'National', 'international' => 'International'];

    /**
     * @param array<string, mixed> $intention one row of Intention::ownedBy()
     * @param array<int, array<string, mixed>> $help its help requests
     */
    public function __construct(private array $intention, private array $help, private string $csrfToken)
    {
    }

    public function render(): string
    {
        $i = $this->intention;
        $id = (int) $i['id'];
        $actions = [new IntentionActionView('link', Url::to('intention', 'show', ['id' => $id]), 'Ouvrir', 'btn btn-outline-secondary btn-sm', $this->csrfToken)];
        if ($i['status'] === 'open') {
            $actions[] = new IntentionActionView('link', Url::to('project', 'new', ['intention' => $id]), 'Convertir en projet', 'btn btn-outline-primary btn-sm', $this->csrfToken);
            $actions[] = new IntentionActionView('link', Url::to('intention', 'abandon', ['id' => $id]), 'Abandonner', 'btn btn-outline-danger btn-sm', $this->csrfToken);
        }
        if ($i['archived_at'] === null) {
            $actions[] = new IntentionActionView('post', Url::to('intention', 'archive', ['id' => $id]), 'Archiver', 'btn btn-outline-secondary btn-sm', $this->csrfToken,
                'Archiver l\'intention « ' . $i['title'] . ' » ? Elle sera masquée de votre liste, mais elle restera comptée dans les statistiques.');
        }

        return $this->fill(<<<'HTML'
<tr>
    <td><strong>{{title}}</strong><br><span class="text-body-secondary small">{{idea}}</span>{{help}}</td>
    <td>{{scope}}</td>
    <td>{{type}}</td>
    <td>{{program}}</td>
    <td>{{created}}</td>
    <td>{{state}}{{archived}}</td>
    <td><div class="d-flex flex-wrap gap-2">{{actions}}</div></td>
</tr>
HTML, [
            'title'    => $i['title'],
            'help'     => $this->help === [] && !HelpRequest::allowedOnIntention($i) ? [] : new HelpRequestListView($this->help, HelpRequest::allowedOnIntention($i) ? Url::to('help', 'new', ['intention' => $id]) : null),
            'idea'     => mb_strimwidth($i['idea'], 0, 140, '…'),
            'scope'    => self::SCOPES[$i['scope'] ?? ''] ?? '—',
            'type'     => $i['type_label'] ?? '—',
            'program'  => $i['program_acronym'] ?? '—',
            'created'  => new DateView($i['created_at']),
            'state'    => new StatusPillView($i['status']),
            'archived' => $i['archived_at'] === null ? [] : [' ', new StatusPillView('archived')],
            'actions'  => $actions,
        ]);
    }
}
