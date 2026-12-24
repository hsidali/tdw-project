<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Form\TextareaFieldView;
use App\Views\Components\Ui\AlertView;
use App\Models\EvaluationFeedback;
use App\Models\HelpRequest;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\EmptyStateView;
use App\Views\Components\Ui\ProjectLineView;
use App\Views\Components\Ui\StatusPillView;

/**
 * A project's page, for every account allowed to read it: its facts, partners,
 * documents, outcome, help requests and history. When the account may work on
 * the project ($canWork: its holder, or its institution's manager) the page also
 * has the form that declares the next state (asking for confirmation when it is
 * a submission, which freezes the project), the action buttons and the pop-up that
 * cancels a submission. Everybody else gets the same page without any action.
 */
final class ProjectShowView extends View
{
    private const STATE_LABELS = [
        'draft' => 'Brouillon', 'preparation' => 'En préparation', 'submitted' => 'Soumis', 'evaluation' => 'En évaluation',
    ];
    private const TEMPLATE = <<<'HTML'
<h1 class="page-title">{{title}}</h1>
<p class="mb-4">{{state}}</p>
{{standIn}}
{{error}}
{{line}}
<div class="d-flex flex-wrap gap-2 mb-4">{{buttons}}</div>
<div class="row gx-xl-5">
    <div class="col-lg-8">
        {{form}}
        <h2 class="h5 mt-4">Fiche du projet</h2>
        {{facts}}
        <h2 class="h5 mt-5">Partenaires</h2>
        <div class="mb-3">{{partners}}</div>
        {{documents}}
        {{outcome}}
        {{feedbackForm}}
    </div>
    <div class="col-lg-4">
        <h2 class="h5 mt-4 mb-3">Historique</h2>
        <ol class="list-unstyled timeline">{{items}}</ol>
        <h2 class="h5 mt-5">Demandes d'aide</h2>
        {{help}}
        {{ask}}
    </div>
</div>
<p class="mt-4"><a href="{{back}}">Retour</a></p>
{{modal}}
HTML;
    private const EDITABLE = ['draft', 'preparation'];
    private const DECIDABLE = ['submitted', 'evaluation'];
    private const FEEDBACK_STATES = ['submitted', 'evaluation', 'accepted', 'refused'];

    /**
     * @param array<string, mixed>              $project
     * @param array<int, array<string, mixed>>  $history  Rows of StatusHistory::forProject().
     * @param string[]                          $targets  The states the project may be declared to.
     * @param array<string, string>             $typed    What the holder typed in the declaration, cancellation or feedback form.
     * @param array<int, array<string, mixed>>  $feedback Rows of EvaluationFeedback::forProject().
     * @param array<int, array<string, mixed>>  $causes   Rows of FailureCause::forProject().
     * @param array<int, array<string, mixed>>  $documents Rows of ProjectDocument::forProject().
     * @param array<int, array<string, mixed>>  $helpRequests Rows of HelpRequest::forProject().
     * @param array<int, array<string, mixed>>  $partners Rows of ProjectPartner::forProject().
     */
    public function __construct(
        private string $csrfToken,
        private array $project,
        private array $history,
        private array $targets,
        private array $typed,
        private ?string $error,
        private string $today,
        private array $feedback,
        private array $causes,
        private array $documents,
        private array $helpRequests,
        private bool $canUnarchive,
        private string $backUrl,
        /** The holder's name, shown to the manager standing in for them; null for the holder. */
        private ?string $holderName,
        private bool $canWork,
        /** Whether this account may ask for help on the project (holders only). */
        private bool $canAskHelp,
        private array $partners,
        /** Whether this account may correct a mistake nobody else can undo (the superadmin). */
        private bool $canCorrect,
    ) {
    }

    public function render(): string
    {
        $id = $this->project['id'];
        $facts = new ProjectFactsView($this->project);
        $items = [];
        foreach ($this->history as $row) {
            $items[] = new TimelineItemView($row);
        }
        $partners = [];
        foreach ($this->partners as $partner) {
            $partners[] = new PartnerRowView($partner, $id, $this->csrfToken, false);
        }
        $readOnly = [
            'title' => $this->project['title'],
            'state' => [new StatusPillView($this->project['status']), $this->project['archived_at'] === null ? [] : [' ', new StatusPillView('archived')]],
            'line' => new ProjectLineView($this->project['status'], $this->history),
            'facts' => $facts,
            'partners' => $partners === [] ? new EmptyStateView('Aucun partenaire pour le moment.') : $partners,
            'documents' => new DocumentsView($this->csrfToken, $this->project, $this->documents, $this->typed['doc_type'] ?? null, $this->canWork),
            'outcome' => new ProjectOutcomeView($this->project, $this->feedback, $this->causes),
            'help' => $this->helpRequests === [] ? new EmptyStateView('Aucune demande d\'aide pour le moment.') : new HelpRequestListView($this->helpRequests, null),
            'ask' => $this->canAskHelp && HelpRequest::allowedOnProject($this->project) ? new ButtonLinkView(Url::to('help', 'new', ['project' => $id]), 'Demander de l\'aide', 'btn btn-outline-primary btn-sm') : [],
            'items' => $items,
            'back' => $this->backUrl,
        ];
        if (!$this->canWork) {
            // The admin roles read only, yet the policy lets them unarchive, and the superadmin correct.
            $archived = $this->project['archived_at'] !== null;
            $unarchive = $this->canUnarchive && $archived;
            return $this->fill(self::TEMPLATE, $readOnly + ['buttons' => [
                    $unarchive ? $this->unarchiveButton() : [],
                    $this->canCorrect && !$archived ? new ButtonLinkView(Url::to('correction', 'new', ['id' => $id]), 'Corriger l\'état', 'btn btn-outline-danger') : [],
                ],
                'standIn' => [], 'error' => [], 'form' => [], 'feedbackForm' => [], 'modal' => $unarchive ? new ConfirmModalView() : [],
            ]);
        }

        $options = [];
        foreach ($this->targets as $state) {
            $options[$state] = self::STATE_LABELS[$state];
        }
        $form = $this->targets === [] ? [] : new DeclarationFormView(
            Url::to('project', 'declare', ['id' => $this->project['id']]),
            new CsrfFieldView($this->csrfToken),
            new SelectFieldView('status', 'Le projet est maintenant…', $options, $this->typed['status'] ?? null),
            new FormFieldView('event_date', 'Date de l\'événement', 'date', $this->typed['event_date'] ?? $this->today, null, ['required' => true, 'max' => $this->today]),
            new TextareaFieldView('comment', 'Commentaire (facultatif)', $this->typed['comment'] ?? '', null, false, 2),
            in_array('evaluation', $this->targets, true) ? $this->declarationConfirm() : [],
        );
        // A refused cancellation shows its error in the pop-up, which opens again.
        $cancelFailed = $this->error !== null && isset($this->typed['reason']);
        $cancel = $this->project['status'] === 'submitted' ? new CancelDeclarationFormView(
            Url::to('project', 'cancel', ['id' => $this->project['id']]),
            new CsrfFieldView($this->csrfToken),
            new TextareaFieldView('reason', 'Motif de l\'annulation', $this->typed['reason'] ?? '', null, true, 3),
            $cancelFailed ? new AlertView('error', $this->error) : null,
        ) : [];

        $status = $this->project['status'];
        $buttons = [];
        if (in_array($status, self::EDITABLE, true)) {
            $buttons[] = new ButtonLinkView(Url::to('project', 'edit', ['id' => $id]), 'Modifier', 'btn btn-outline-primary');
        }
        if (in_array($status, self::DECIDABLE, true)) {
            $buttons[] = new ButtonLinkView(Url::to('project', 'decide', ['id' => $id]), 'Enregistrer la décision', 'btn btn-primary');
        }
        $buttons[] = new ButtonLinkView(Url::to('project', 'partners', ['id' => $id]), 'Gérer les partenaires', 'btn btn-outline-primary');
        $buttons[] = $cancel;
        if ($this->project['archived_at'] !== null) {
            if ($this->canUnarchive) {
                $buttons[] = $this->unarchiveButton();
            }
        } elseif (in_array($status, ['draft', 'preparation'], true)) {
            $buttons[] = new ButtonLinkView(Url::to('project', 'archive', ['id' => $id]), 'Archiver', 'btn btn-outline-secondary');
        } else {
            $buttons[] = new PostButtonView(Url::to('project', 'archive', ['id' => $id]), new CsrfFieldView($this->csrfToken), 'Archiver', 'btn btn-outline-secondary',
                ArchiveFormView::CONFIRM);
        }
        $feedbackForm = in_array($status, self::FEEDBACK_STATES, true) ? new FeedbackFormView(
            Url::to('project', 'feedback', ['id' => $id]),
            new CsrfFieldView($this->csrfToken),
            new SelectFieldView('kind', 'Nature', EvaluationFeedback::KINDS, $this->typed['kind'] ?? 'comment', null, true, [], null),
            new FormFieldView('received_on', 'Reçu le', 'date', $this->typed['received_on'] ?? $this->today, null, ['required' => true, 'max' => $this->today]),
            new TextareaFieldView('body', 'Texte', $this->typed['body'] ?? '', null, true, 3),
        ) : [];

        return $this->fill(self::TEMPLATE, $readOnly + [
            'standIn' => $this->holderName === null ? [] : new AlertView('info', 'Vous agissez à la place du porteur : ' . $this->holderName . '.'),
            'error' => $this->error === null || $cancelFailed ? [] : new AlertView('error', $this->error),
            'form'  => $form,
            'buttons' => $buttons,
            'feedbackForm' => $feedbackForm,
            'modal' => new ConfirmModalView(),
        ]);
    }

    /** @return View[] the attributes that ask before the declarations that lock the project: "submitted" and, further on, "evaluation" */
    private function declarationConfirm(): array
    {
        $submitting = in_array('submitted', $this->targets, true);
        return [
            new AttributeView('data-confirm', $submitting
                ? 'Une fois la soumission déclarée, le projet ne sera plus modifiable (titre, portée, type, programme, appel, budget). Vous pourrez l\'annuler tant qu\'il est « Soumis », mais plus une fois « En évaluation ».'
                : 'Déclarer le projet en évaluation ? Sa soumission ne pourra plus être annulée.'),
            new AttributeView('data-confirm-field', 'status'),
            new AttributeView('data-confirm-value', $submitting ? 'submitted evaluation' : 'evaluation'),
        ];
    }

    private function unarchiveButton(): View
    {
        // Only a project that was never submitted gave causes when it was archived.
        $causes = in_array($this->project['status'], ['draft', 'preparation'], true) ? ' Les causes notées à l\'archivage seront effacées.' : '';
        return new PostButtonView(
            Url::to('project', 'unarchive', ['id' => $this->project['id']]), new CsrfFieldView($this->csrfToken), 'Désarchiver', 'btn btn-outline-secondary',
            'Désarchiver ce projet ? Il redeviendra actif.' . $causes,
        );
    }
}
