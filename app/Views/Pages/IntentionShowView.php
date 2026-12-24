<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Models\HelpRequest;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Table\IntentionActionView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\EmptyStateView;
use App\Views\Components\Ui\StatusPillView;

/**
 * An intention's page, for every account allowed to read it: the idea, its
 * status, the causes if it was abandoned, its help requests and its history.
 * The action buttons only appear when the account may work on the intention
 * ($canWork); the help button also needs a holder ($canAskHelp).
 */
final class IntentionShowView extends View
{
    private const SCOPES = ['national' => 'National', 'international' => 'International'];

    /**
     * @param array<string, mixed>             $intention Row of Intention::details().
     * @param array<int, array<string, mixed>> $causes    Rows of FailureCause::forIntention().
     * @param array<int, array<string, mixed>> $help      Rows of HelpRequest::forIntentions() for this intention.
     * @param array<int, array<string, mixed>> $history   Rows of StatusHistory::forIntention().
     */
    public function __construct(
        private string $csrfToken,
        private array $intention,
        private array $causes,
        private array $help,
        private array $history,
        private bool $canWork,
        private bool $canAskHelp,
    ) {
    }

    public function render(): string
    {
        $i = $this->intention;
        $id = (int) $i['id'];
        $actions = [];
        if ($this->canWork) {
            // Converting creates a project in the holder's name: only the holder may.
            if ($i['status'] === 'open' && $this->canAskHelp) {
                $actions[] = new IntentionActionView('link', Url::to('project', 'new', ['intention' => $id]), 'Convertir en projet', 'btn btn-primary', $this->csrfToken);
            }
            if ($i['status'] === 'open') {
                $actions[] = new IntentionActionView('link', Url::to('intention', 'abandon', ['id' => $id]), 'Abandonner', 'btn btn-outline-danger', $this->csrfToken);
            }
            if ($i['archived_at'] === null) {
                $actions[] = new IntentionActionView('post', Url::to('intention', 'archive', ['id' => $id]), 'Archiver', 'btn btn-outline-secondary', $this->csrfToken,
                    'Archiver l\'intention « ' . $i['title'] . ' » ? Elle sera masquée de la liste du porteur, mais elle restera comptée dans les statistiques.');
            }
        }

        $facts = ['Portée' => self::SCOPES[$i['scope'] ?? ''] ?? null, 'Type' => $i['type_label'], 'Programme' => $i['program_name'], 'Appel' => $i['call_title'],
            'Établissement' => $i['institution_name'], 'Porteur' => $i['holder_name'], 'Déclarée le' => new DateView($i['created_at'])];
        $rows = [];
        foreach ($facts as $label => $value) {
            $rows[] = [new ElementView('dt', $label, 'col-sm-3'), new ElementView('dd', $value ?? '—', 'col-sm-9')];
        }
        $items = [];
        foreach ($this->history as $row) {
            $items[] = new TimelineItemView($row, true);
        }
        $causes = [];
        foreach ($this->causes as $c) {
            $causes[] = new ElementView('li', $c['label'] . ($c['is_primary'] ? ' (principale)' : '') . ($c['other_text'] === null ? '' : ' — ' . $c['other_text']));
        }

        return $this->fill(<<<'HTML'
<h1 class="page-title">{{title}}</h1>
<p class="mb-4">{{state}}</p>
<div class="d-flex flex-wrap gap-2 mb-4">{{actions}}</div>
<div class="row gx-xl-5">
    <div class="col-lg-8">
        <h2 class="h5 mt-4">L'idée</h2>
        <p>{{idea}}</p>
        <dl class="row">{{facts}}</dl>
        {{causes}}
    </div>
    <div class="col-lg-4">
        <h2 class="h5 mt-4 mb-3">Historique</h2>
        <ol class="list-unstyled timeline">{{items}}</ol>
        <h2 class="h5 mt-5">Demandes d'aide</h2>
        {{help}}
        {{ask}}
    </div>
</div>
{{modal}}
HTML, [
            'title' => $i['title'],
            'state' => [new StatusPillView($i['status']), $i['archived_at'] === null ? [] : [' ', new StatusPillView('archived')]],
            'actions' => $actions,
            'idea' => $i['idea'],
            'facts' => $rows,
            'causes' => $i['status'] === 'abandoned' ? [
                new ElementView('h2', 'Causes d\'abandon', 'h5 mt-4'),
                new ElementView('ul', $causes, 'list-unstyled'),
                $i['abandon_note'] === null ? [] : new ElementView('p', 'Remarque : ' . $i['abandon_note'], 'small'),
            ] : [],
            'help' => $this->help === [] ? new EmptyStateView('Aucune demande d\'aide pour le moment.') : new HelpRequestListView($this->help, null),
            'ask' => $this->canAskHelp && HelpRequest::allowedOnIntention($i) ? new ButtonLinkView(Url::to('help', 'new', ['intention' => $id]), 'Demander de l\'aide', 'btn btn-outline-primary btn-sm') : [],
            'items' => $items,
            'modal' => new ConfirmModalView(),
        ]);
    }
}
