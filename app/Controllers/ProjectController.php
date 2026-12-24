<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\FileStorage;
use App\Core\Response;
use App\Core\Url;
use App\Models\Account;
use App\Models\Call;
use App\Models\EvaluationFeedback;
use App\Models\FailureCause;
use App\Models\Country;
use App\Models\FundingProgram;
use App\Models\Partner;
use App\Models\ProjectPartner;
use App\Models\HelpRequest;
use App\Models\Intention;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectLifecycle;
use App\Models\ProjectType;
use App\Models\StatusHistory;
use App\Views\Pages\ArchiveFormView;
use App\Views\Pages\DecisionFormView;
use App\Views\Pages\ErrorView;
use App\Views\Pages\PartnersView;
use App\Views\Pages\ProjectFormView;
use App\Views\Pages\ProjectShowView;
use App\Views\Pages\ProjectsView;
use DateTimeImmutable;

/**
 * A holder's projects: list their own, create one (from scratch or by
 * converting an intention), edit it while it is a draft or in
 * preparation, declare its states and cancel a mistaken submission. Creating
 * and listing need the 'project.declare' ability (holders). The project's page
 * is open to every account the policy lets read it ('project.read'). Every
 * other page on one existing project needs 'holder.work' (a holder, or the manager standing in
 * for them) and asks the policy 'project.manage' for that project.
 */
final class ProjectController extends Controller
{
    private const SCOPES = ['national', 'international'];
    private const CURRENCIES = ['DZD', 'EUR', 'USD'];
    /** The states a project may be created in, and the ones in which it can still be edited. */
    private const START_STATES = ['draft', 'preparation', 'submitted'];
    private const EDITABLE_STATES = ['draft', 'preparation'];

    /** The holder's own projects; archived ones only with ?archived=1. */
    public function index(): Response
    {
        $withArchived = $this->request->query('archived') === '1';
        $projects = (new Project($this->app->db()))->ownedBy($this->request->account()['id'], $withArchived);
        return $this->page('Mes projets', new ProjectsView($projects, $withArchived));
    }

    /**
     * GET: the form. POST: checks and saves it. With ?intention=ID the form
     * starts filled from that intention, and saving converts it.
     */
    public function new(): Response
    {
        $intention = null;
        $intentionId = $this->request->query('intention', '');
        if ($intentionId !== '') {
            $intention = ctype_digit($intentionId) ? (new Intention($this->app->db()))->find((int) $intentionId) : null;
            if ($intention === null) {
                return $this->notFound('Cette intention n\'existe pas.');
            }
            if (!$this->can('intention.manage', $intention)) {
                return $this->forbidden();
            }
            if ($intention['status'] !== 'open') {
                return $this->conflict('Cette intention a déjà été convertie ou abandonnée.');
            }
        }

        if ($this->request->method === 'GET') {
            $typed = ['status' => 'draft'];
            if ($intention !== null) {
                $typed = ['title' => $intention['title'], 'summary' => $intention['idea'], 'scope' => (string) $intention['scope'],
                    'project_type_id' => (string) $intention['project_type_id'], 'program_id' => (string) $intention['program_id'],
                    'call_id' => (string) $intention['call_id'], 'status' => 'draft'];
            }
            return $this->form($typed, [], $intention['id'] ?? null);
        }

        [$values, $errors] = $this->checkedForm();
        $state = $this->request->input('status', 'draft');
        if (!in_array($state, self::START_STATES, true)) {
            $errors['status'] = 'Choisissez « Brouillon », « En préparation » ou « Soumis ».';
        } elseif ($state === 'submitted' && $values['program_id'] === null) {
            $errors['program_id'] = 'Un projet soumis a un programme de financement : choisissez-en un.';
        }
        if ($errors !== []) {
            return $this->form($this->typedForm() + ['status' => $state], $errors, $intention['id'] ?? null, 422);
        }

        $account = $this->request->account();
        $id = (new Project($this->app->db()))->create(
            $account['id'], (int) $account['institution_id'], $state, $values, $intention['id'] ?? null, $this->app->clock()->now(), $this->auditLog(),
        );
        if ($id === null) {
            return $this->conflict('Cette intention a déjà été convertie ou abandonnée.');
        }
        $this->request->session->flash('Projet enregistré.');
        return $this->redirect(Url::to('project', 'index'));
    }

    /** GET: the form filled with the project. POST: checks and saves it. */
    public function edit(): Response
    {
        $id = $this->request->query('id', '');
        $project = ctype_digit($id) ? (new Project($this->app->db()))->find((int) $id) : null;
        if ($project === null) {
            return $this->notFound('Ce projet n\'existe pas.');
        }
        if (!$this->can('project.manage', $project)) {
            return $this->forbidden();
        }
        if (!in_array($project['status'], self::EDITABLE_STATES, true)) {
            return $this->conflict('Ce projet n\'est plus modifiable : il a été soumis.');
        }

        if ($this->request->method === 'GET') {
            $typed = [];
            foreach (Project::FIELDS as $field) {
                $typed[$field] = (string) $project[$field];
            }
            return $this->form($typed, [], null, 200, $project['id']);
        }

        [$values, $errors] = $this->checkedForm();
        if ($errors !== []) {
            return $this->form($this->typedForm(), $errors, null, 422, $project['id']);
        }
        if (!(new Project($this->app->db()))->update($project['id'], $values, $this->auditLog())) {
            return $this->conflict('Ce projet n\'est plus modifiable : il a été soumis.');
        }
        $this->request->session->flash('Projet modifié.');
        return $this->redirect($this->backAfterEdit($project['id']));
    }

    /** The project's page, for whoever the policy lets read it; the action buttons only for whoever may work on it. */
    public function show(): Response
    {
        $id = $this->request->query('id', '');
        $project = ctype_digit($id) ? (new Project($this->app->db()))->find((int) $id) : null;
        if ($project === null) {
            return $this->notFound('Ce projet n\'existe pas.');
        }
        return $this->can('project.read', $project) ? $this->showPage($project, [], null) : $this->forbidden();
    }

    /** Declares that the project reached a new state, on the day it happened. */
    public function declare(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }

        $typed = [
            'status' => $this->request->input('status', ''),
            'event_date' => $this->request->input('event_date', ''),
            'comment' => trim($this->request->input('comment', '')),
        ];
        if ($typed['status'] === '') {
            return $this->showPage($project, $typed, 'Choisissez le nouvel état du projet.', 422);
        }

        // The day defaults to today; anything else must be a real YYYY-MM-DD date.
        $day = $typed['event_date'] === '' ? $this->app->clock()->now()->format('Y-m-d') : $typed['event_date'];
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        if ($date === false || $date->format('Y-m-d') !== $day) {
            return $this->showPage($project, $typed, 'La date n\'est pas une date valide.', 422);
        }

        $error = (new ProjectLifecycle($this->app->db()))->declare(
            $project['id'], $typed['status'], $day, $typed['comment'] === '' ? null : $typed['comment'],
            $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $this->showPage($project, $typed, $error, 422);
        }
        $this->request->session->flash('Déclaration enregistrée.');
        return $this->redirect(Url::to('project', 'show', ['id' => $project['id']]));
    }

    /** Attaches a document to the project (the file is in the form's `document` field). */
    public function upload(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }
        $typed = ['doc_type' => $this->request->input('doc_type', '')];
        $file = $this->request->files['document'] ?? [];
        $error = (new ProjectDocument($this->app->db()))->add(
            $project['id'], $typed['doc_type'], is_array($file) ? $file : [], new FileStorage($this->app->uploadDir()),
            $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $this->showPage($project, $typed, $error, 422);
        }
        $this->request->session->flash('Document ajouté.');
        return $this->redirect(Url::to('project', 'show', ['id' => $project['id']]));
    }

    /** Removes a document (logically), as long as the project is not submitted. ?id= is the document. */
    public function removeDocument(): Response
    {
        $document = $this->documentOf('project.manage');
        if ($document instanceof Response) {
            return $document;
        }
        $error = (new ProjectDocument($this->app->db()))->remove((int) $document['id'], $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog());
        if ($error !== null) {
            return $this->conflict($error);
        }
        $this->request->session->flash('Document retiré.');
        return $this->redirect(Url::to('project', 'show', ['id' => $document['project_id']]));
    }

    /** Sends a document's file, to the accounts the policy allows to read its project. ?id= is the document. */
    public function download(): Response
    {
        $document = $this->documentOf('project.read');
        if ($document instanceof Response) {
            return $document;
        }
        $path = (new FileStorage($this->app->uploadDir()))->path(ProjectDocument::folder((int) $document['project_id']), $document['stored_name']);
        if (!is_file($path)) {
            return $this->notFound('Le fichier de ce document est introuvable.');
        }
        // Quotes and control characters are dropped from the name; the UTF-8 form carries the accents.
        $name = preg_replace('/[\x00-\x1F"\\\\]/', '', $document['original_name']);
        return new Response(200, [
            'Content-Type' => $document['file_type'],
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^\x20-\x7E]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name),
        ], (string) file_get_contents($path));
    }

    /** Cancels a submission declared by mistake; the reason is required. */
    public function cancel(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }

        $reason = trim($this->request->input('reason', ''));
        $error = (new ProjectLifecycle($this->app->db()))->cancelSubmission(
            $project['id'], $reason, $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $this->showPage($project, ['reason' => $reason], $error, 422);
        }
        $this->request->session->flash('Déclaration annulée.');
        return $this->redirect(Url::to('project', 'show', ['id' => $project['id']]));
    }

    /** GET: the decision form. POST: records the funder's decision, with its causes and first evaluator feedback. */
    public function decide(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }
        if (!in_array($project['status'], ['submitted', 'evaluation'], true)) {
            return $this->conflict('Seul un projet soumis ou en évaluation peut recevoir une décision.');
        }
        $typed = ['outcome' => '', 'decision_date' => '', 'comment' => '', 'primary' => '', 'other_text' => '', 'feedback_kind' => 'comment', 'feedback_body' => '', 'causes' => []];
        if ($this->request->method === 'GET') {
            return $this->decisionForm($project, $typed, null);
        }

        foreach (['outcome', 'decision_date', 'primary', 'other_text', 'feedback_kind'] as $field) {
            $typed[$field] = $this->request->input($field, '');
        }
        foreach (['comment', 'feedback_body'] as $field) {
            $typed[$field] = trim($this->request->input($field, ''));
        }
        $typed['causes'] = $this->postedIds('causes');
        $day = $this->dayOrToday($typed['decision_date']);
        if ($day === null) {
            return $this->decisionForm($project, $typed, 'La date n\'est pas une date valide.', 422);
        }

        $error = (new ProjectLifecycle($this->app->db()))->decide(
            $project['id'], $typed['outcome'], $day, $typed['comment'] === '' ? null : $typed['comment'],
            $typed['causes'], ctype_digit($typed['primary']) ? (int) $typed['primary'] : null, trim($typed['other_text']),
            ['kind' => $typed['feedback_kind'], 'body' => $typed['feedback_body']],
            $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $this->decisionForm($project, $typed, $error, 422);
        }
        $this->request->session->flash('Décision enregistrée.');
        return $this->redirect(Url::to('project', 'show', ['id' => $project['id']]));
    }

    /** Adds an evaluator comment or recommendation to a project that was submitted. */
    public function feedback(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }
        if (!in_array($project['status'], ['submitted', 'evaluation', 'accepted', 'refused'], true)) {
            return $this->conflict('Un projet jamais soumis n\'a pas de retour d\'évaluateur.');
        }
        $typed = ['kind' => $this->request->input('kind', ''), 'body' => trim($this->request->input('body', '')), 'received_on' => $this->request->input('received_on', '')];
        $day = $this->dayOrToday($typed['received_on']);
        if ($day === null) {
            return $this->showPage($project, $typed, 'La date n\'est pas une date valide.', 422);
        }
        $error = (new EvaluationFeedback($this->app->db()))->add(
            $project['id'], $typed['kind'], $typed['body'], $day, $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $this->showPage($project, $typed, $error, 422);
        }
        $this->request->session->flash('Retour d\'évaluateur enregistré.');
        return $this->redirect(Url::to('project', 'show', ['id' => $project['id']]));
    }

    /** GET: the archive form (only a never-submitted project needs one). POST: archives the project. */
    public function archive(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }
        if ($project['archived_at'] !== null) {
            return $this->conflict('Ce projet est déjà archivé.');
        }
        $needsCauses = in_array($project['status'], self::EDITABLE_STATES, true);
        $show = Url::to('project', 'show', ['id' => $project['id']]);
        if ($this->request->method === 'GET') {
            return $needsCauses ? $this->archiveForm($project, [], '', '', null) : $this->redirect($show);
        }

        $chosen = $this->postedIds('causes');
        $primary = ctype_digit($this->request->input('primary', '')) ? (int) $this->request->input('primary') : null;
        $otherText = trim($this->request->input('other_text', ''));
        $error = (new ProjectLifecycle($this->app->db()))->archive(
            $project['id'], $chosen, $primary, $otherText, $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $needsCauses ? $this->archiveForm($project, $chosen, $primary === null ? '' : (string) $primary, $otherText, $error, 422) : $this->conflict($error);
        }
        $this->request->session->flash('Projet archivé.');
        return $this->redirect($show);
    }

    /** Brings an archived project back: the manager of its institution and the admin roles, not the holder. */
    public function unarchive(): Response
    {
        $id = $this->request->query('id', '');
        $project = ctype_digit($id) ? (new Project($this->app->db()))->find((int) $id) : null;
        if ($project === null) {
            return $this->notFound('Ce projet n\'existe pas.');
        }
        if (!$this->can('project.unarchive', $project)) {
            return $this->forbidden();
        }
        $error = (new ProjectLifecycle($this->app->db()))->unarchive(
            $project['id'], $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $this->conflict($error);
        }
        $this->request->session->flash('Projet désarchivé.');
        return $this->redirect(Url::to('project', 'show', ['id' => $project['id']]));
    }

    /** The project's partners, and the forms that add, create or remove them. */
    public function partners(): Response
    {
        $project = $this->target();
        return $project instanceof Response ? $project : $this->partnersPage($project, [], null, null);
    }

    /** Adds an existing partner (chosen in the search) to the project. */
    public function partnerAdd(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }
        $partnerId = $this->request->input('partner_id', '');
        if (!ctype_digit($partnerId)) {
            return $this->partnersPage($project, [], 'Choisissez un partenaire dans la liste proposée.', null, 422);
        }
        $error = (new ProjectPartner($this->app->db()))->add($project['id'], (int) $partnerId, $this->request->input('role', ''), $this->auditLog());
        return $this->partnersDone($project, $error, 'Partenaire ajouté.');
    }

    /** Creates a partner and adds it; when it already exists in that country, offers the existing one instead. */
    public function partnerCreate(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }
        $db = $this->app->db();
        $typed = [];
        foreach (['name', 'country_create', 'city', 'type', 'website', 'new_role'] as $field) {
            $typed[$field] = trim($this->request->input($field, ''));
        }

        $links = new ProjectPartner($db);
        if (($error = $links->refusal($project['id'], $typed['new_role'])) !== null) {
            return $this->partnersDone($project, $error, '', $typed);
        }
        $countries = (new Country($db))->options();
        $error = match (true) {
            $typed['name'] === '' || mb_strlen($typed['name']) > 255 => 'Le nom est obligatoire (255 caractères au plus).',
            Partner::normalise($typed['name']) === '' => 'Ce nom ne dit pas de quelle organisation il s\'agit : précisez-le.',
            !ctype_digit($typed['country_create']) || !isset($countries[(int) $typed['country_create']]) => 'Choisissez le pays du partenaire.',
            $typed['city'] === '' || mb_strlen($typed['city']) > 100 => 'La ville est obligatoire (100 caractères au plus).',
            !isset(Partner::TYPES[$typed['type']]) => 'Choisissez le type du partenaire.',
            $typed['website'] !== '' && (mb_strlen($typed['website']) > 255 || !preg_match('#^https?://[^\s]+$#i', $typed['website'])) => 'Le site web commence par http:// ou https://.',
            default => null,
        };
        if ($error !== null) {
            return $this->partnersPage($project, $typed, $error, null, 422);
        }

        $account = $this->request->account();
        $created = (new Partner($db))->create([
            'name' => $typed['name'], 'country_id' => (int) $typed['country_create'], 'city' => $typed['city'],
            'type' => $typed['type'], 'website' => $typed['website'] === '' ? null : $typed['website'],
        ], $account['id'], $this->app->clock()->now(), $this->auditLog());
        if (isset($created['existing']) && $created['existing']['deleted_at'] !== null) {
            return $this->partnersPage($project, $typed, 'Ce partenaire a été retiré de la plateforme : contactez un administrateur.', null, 422);
        }
        if (isset($created['existing'])) {
            return $this->partnersPage($project, $typed, 'Ce partenaire existe déjà.', $created['existing'], 422);
        }
        $error = $links->add($project['id'], $created['id'], $typed['new_role'], $this->auditLog());
        return $this->partnersDone($project, $error, 'Partenaire créé et ajouté.', $typed);
    }

    public function partnerRemove(): Response
    {
        $project = $this->target();
        if ($project instanceof Response) {
            return $project;
        }
        $partnerId = $this->request->query('partner_id', '');
        $error = ctype_digit($partnerId) ? (new ProjectPartner($this->app->db()))->remove($project['id'], (int) $partnerId, $this->auditLog()) : 'Ce partenaire n\'est pas dans le projet.';
        return $this->partnersDone($project, $error, 'Partenaire retiré.');
    }

    /** Ajax: does the chosen program ask for a budget estimate? Answers {"budget": true|false}. */
    public function budget(): Response
    {
        $id = $this->request->query('program_id', '');
        $mode = ctype_digit($id) ? (new FundingProgram($this->app->db()))->budgetMode((int) $id) : null;
        return Response::json(['budget' => $mode === 'estimate']);
    }

    // ---------------------------------------------------------------

    /** Flashes $success and goes back to the partners page, or answers the refusal: 409 when the project is locked, else the page with the message. */
    private function partnersDone(array $project, ?string $error, string $success, array $typed = []): Response
    {
        if ($error === null) {
            $this->request->session->flash($success);
            return $this->redirect(Url::to('project', 'partners', ['id' => $project['id']]));
        }
        $locked = !in_array((new Project($this->app->db()))->find($project['id'])['status'], self::EDITABLE_STATES, true);
        return $locked ? $this->conflict($error) : $this->partnersPage($project, $typed, $error, null, 422);
    }

    /**
     * @param array<string, string> $typed
     * @param array<string, mixed>|null $existing the partner already registered, to offer
     */
    private function partnersPage(array $project, array $typed, ?string $error, ?array $existing, int $status = 200): Response
    {
        $view = new PartnersView(
            Csrf::token($this->request->session), $project, (new ProjectPartner($this->app->db()))->forProject($project['id']),
            (new Country($this->app->db()))->options(), in_array($project['status'], self::EDITABLE_STATES, true), $typed, $error, $existing,
        );
        return $this->page('Partenaires', $view, $status);
    }

    /** The document named by ?id=, when it exists and the policy gives this account $ability on its project; otherwise the error page. */
    private function documentOf(string $ability): array|Response
    {
        $id = $this->request->query('id', '');
        $document = ctype_digit($id) ? (new ProjectDocument($this->app->db()))->find((int) $id) : null;
        if ($document === null) {
            return $this->notFound('Ce document n\'existe pas.');
        }
        $project = (new Project($this->app->db()))->find((int) $document['project_id']);
        return $project !== null && $this->can($ability, $project) ? $document : $this->forbidden();
    }

    /** Where an edit goes back to: the holder's list, or the project's page for the manager standing in. */
    private function backAfterEdit(int $projectId): string
    {
        return $this->can('project.declare') ? Url::to('project', 'index') : Url::to('project', 'show', ['id' => $projectId]);
    }

    /** The project named by ?id=, or the 404 / 403 response when it does not exist / is not this account's to work on. */
    private function target(): array|Response
    {
        $id = $this->request->query('id', '');
        $project = ctype_digit($id) ? (new Project($this->app->db()))->find((int) $id) : null;
        if ($project === null) {
            return $this->notFound('Ce projet n\'existe pas.');
        }
        return $this->can('project.manage', $project) ? $project : $this->forbidden();
    }

    /** A typed day as YYYY-MM-DD (today when empty), or null when it is not a real date. */
    private function dayOrToday(string $typed): ?string
    {
        $day = $typed === '' ? $this->app->clock()->now()->format('Y-m-d') : $typed;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        return $date !== false && $date->format('Y-m-d') === $day ? $day : null;
    }

    private function decisionForm(array $project, array $typed, ?string $error, int $status = 200): Response
    {
        $view = new DecisionFormView(
            Csrf::token($this->request->session), $project, $typed, (new FailureCause($this->app->db()))->forContext('refusal'),
            $error, $this->app->clock()->now()->format('Y-m-d'),
        );
        return $this->page('Enregistrer la décision', $view, $status);
    }

    /** @param int[] $chosen */
    private function archiveForm(array $project, array $chosen, string $primary, string $otherText, ?string $error, int $status = 200): Response
    {
        $view = new ArchiveFormView(
            Csrf::token($this->request->session), $project, (new FailureCause($this->app->db()))->forContext('non_submission'),
            $chosen, $primary, $otherText, $error,
        );
        return $this->page('Archiver le projet', $view, $status);
    }

    /** @param array<string, string> $typed */
    private function showPage(array $project, array $typed, ?string $error, int $status = 200): Response
    {
        $canWork = $this->can('project.manage', $project);
        $standIn = $canWork && !$this->can('project.declare');
        $project = (new Project($this->app->db()))->details($project['id']);
        $view = new ProjectShowView(
            Csrf::token($this->request->session), $project, (new StatusHistory($this->app->db()))->forProject($project['id']),
            ProjectLifecycle::targets($project['status']), $typed, $error, $this->app->clock()->now()->format('Y-m-d'),
            (new EvaluationFeedback($this->app->db()))->forProject($project['id']), (new FailureCause($this->app->db()))->forProject($project['id']),
            (new ProjectDocument($this->app->db()))->forProject($project['id']),
            (new HelpRequest($this->app->db()))->forProject($project['id']),
            $this->can('project.unarchive', $project),
            $this->backUrl(),
            $standIn ? (new Account($this->app->db()))->find($project['holder_id'])['full_name'] ?? null : null,
            $canWork,
            $this->can('project.declare'),
            (new ProjectPartner($this->app->db()))->forProject($project['id']),
            $this->can('project.correct'),
        );
        return $this->page($project['title'], $view, $status);
    }

    /** The list the page goes back to: the holder's projects, the manager's follow-up list, the national table for the others. */
    private function backUrl(): string
    {
        return match (true) {
            $this->can('project.declare') => Url::to('project', 'index'),
            $this->can('institution.manage') => Url::to('manager', 'followup'),
            default => Url::to('home', 'index'),
        };
    }

    private function notFound(string $message): Response
    {
        return $this->page('Erreur 404', new ErrorView(404, $message), 404);
    }

    private function conflict(string $message): Response
    {
        return $this->page('Erreur 409', new ErrorView(409, $message), 409);
    }

    /**
     * Checks the form. Returns the values to save (every column of
     * Project::FIELDS) and the errors by field. Only the title, the scope and
     * the type are required.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function checkedForm(): array
    {
        $errors = [];
        $title = trim($this->request->input('title', ''));
        if ($title === '') {
            $errors['title'] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($title) > 255) {
            $errors['title'] = 'Le titre ne dépasse pas 255 caractères.';
        }
        $summary = $this->optionalText('summary', 5000, 'Le résumé', $errors);
        $teamNote = $this->optionalText('team_note', 2000, 'La note sur l\'équipe', $errors);

        $scope = $this->request->input('scope', '');
        if (!in_array($scope, self::SCOPES, true)) {
            $errors['scope'] = 'Choisissez une portée.';
        }

        $types = (new ProjectType($this->app->db()))->options();
        $typeId = $this->optionalId('project_type_id', $types, $errors, 'Choisissez un type de la liste.');
        if ($typeId === null && !isset($errors['project_type_id'])) {
            $errors['project_type_id'] = 'Choisissez un type.';
        }

        $programs = (new FundingProgram($this->app->db()));
        $programId = $this->optionalId('program_id', $programs->options(), $errors, 'Choisissez un programme de la liste.');
        $calls = (new Call($this->app->db()))->choices();
        $callId = $this->optionalId('call_id', $calls, $errors, 'Choisissez un appel de la liste.');
        if ($callId !== null && !isset($errors['program_id'])) {
            $callProgram = $calls[$callId]['program_id'];
            if ($programId !== null && $programId !== $callProgram) {
                $errors['call_id'] = 'Cet appel n\'appartient pas au programme choisi.';
            }
            $programId ??= $callProgram;
        }
        // The name of an unlisted call only makes sense when no listed call is chosen.
        $otherCall = $callId === null ? $this->optionalText('other_call_name', 255, 'Le nom de l\'appel', $errors) : null;

        // The budget is asked, and kept, only when the program wants an estimate.
        $budget = null;
        $currency = null;
        if ($programId !== null && $programs->budgetMode($programId) === 'estimate') {
            [$budget, $currency] = $this->checkedBudget($errors);
        }

        $start = $this->optionalDate('start_date', 'La date de début', $errors);
        $end = $this->optionalDate('end_date', 'La date de fin', $errors);
        if ($start !== null && $end !== null && $end < $start) {
            $errors['end_date'] = 'La date de fin ne peut pas précéder la date de début.';
        }

        return [[
            'title' => $title, 'summary' => $summary, 'scope' => $scope, 'project_type_id' => $typeId,
            'program_id' => $programId, 'call_id' => $callId, 'other_call_name' => $otherCall,
            'estimated_budget' => $budget, 'currency' => $currency,
            'start_date' => $start, 'end_date' => $end, 'team_note' => $teamNote,
        ], $errors];
    }

    /** @return array{0: ?string, 1: ?string} the budget as "1234.50" and its currency, both null when none was typed */
    private function checkedBudget(array &$errors): array
    {
        $amount = str_replace(',', '.', trim($this->request->input('estimated_budget', '')));
        $currency = $this->request->input('currency', '');
        if ($amount === '') {
            return [null, null];
        }
        if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/', $amount)) {
            $errors['estimated_budget'] = 'Saisissez un montant positif, par exemple 25000 ou 1500.50.';
            return [null, null];
        }
        if (!in_array($currency, self::CURRENCIES, true)) {
            $errors['currency'] = 'Choisissez la devise du budget.';
            return [null, null];
        }
        return [number_format((float) $amount, 2, '.', ''), $currency];
    }

    /** The trimmed text in $field, null when empty; an error when longer than $max. */
    private function optionalText(string $field, int $max, string $name, array &$errors): ?string
    {
        $text = trim($this->request->input($field, ''));
        if (mb_strlen($text) > $max) {
            $errors[$field] = "$name ne dépasse pas $max caractères.";
        }
        return $text === '' ? null : $text;
    }

    /** A date typed as YYYY-MM-DD, null when empty; an error when it is not a real date. */
    private function optionalDate(string $field, string $name, array &$errors): ?string
    {
        $value = $this->request->input($field, '');
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $errors[$field] = "$name n'est pas une date valide.";
            return null;
        }
        return $value;
    }

    /** The id posted in $field when it is one of $allowed's keys; null when empty; an error when anything else. */
    private function optionalId(string $field, array $allowed, array &$errors, string $message): ?int
    {
        $value = $this->request->input($field, '');
        if ($value === '') {
            return null;
        }
        if (!ctype_digit($value) || !isset($allowed[(int) $value])) {
            $errors[$field] = $message;
            return null;
        }
        return (int) $value;
    }

    /** @return array<string, string> What the holder typed in the form. */
    private function typedForm(): array
    {
        $typed = [];
        foreach (Project::FIELDS as $field) {
            $typed[$field] = $this->request->input($field, '');
        }
        return $typed;
    }

    /**
     * @param array<string, string> $typed
     * @param int|null $intentionId the intention being converted, when there is one
     * @param int|null $projectId   the project being edited, when there is one
     */
    private function form(array $typed, array $errors, ?int $intentionId, int $status = 200, ?int $projectId = null): Response
    {
        $db = $this->app->db();
        $programId = ctype_digit($typed['program_id'] ?? '') ? (int) $typed['program_id'] : null;
        $view = new ProjectFormView(
            Csrf::token($this->request->session),
            $typed,
            $errors,
            (new ProjectType($db))->options(),
            (new FundingProgram($db))->options(),
            (new Call($db))->choices(),
            $programId !== null && (new FundingProgram($db))->budgetMode($programId) === 'estimate',
            $projectId === null
                ? Url::to('project', 'new', $intentionId === null ? [] : ['intention' => $intentionId])
                : Url::to('project', 'edit', ['id' => $projectId]),
            Url::to('project', 'budget'),
            $projectId === null,
            $projectId,
        );
        return $this->page($projectId === null ? 'Déclarer un projet' : 'Modifier un projet', $view, $status);
    }
}
