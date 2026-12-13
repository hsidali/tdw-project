<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Call;
use App\Models\FailureCause;
use App\Models\FundingProgram;
use App\Models\HelpRequest;
use App\Models\Intention;
use App\Models\ProjectType;
use App\Models\StatusHistory;
use App\Views\Pages\ErrorView;
use App\Views\Pages\IntentionAbandonView;
use App\Views\Pages\IntentionFormView;
use App\Views\Pages\IntentionShowView;
use App\Views\Pages\IntentionsView;

/**
 * A holder's intentions: declare one, list their own, abandon one with its
 * failure causes, or archive one. Declaring and listing need the
 * 'intention.declare' ability (holders); acting on one intention needs
 * 'holder.work' (a holder, or the manager standing in) and asks the policy
 * 'intention.manage' for that very intention.
 */
final class IntentionController extends Controller
{
    private const SCOPES = ['national', 'international'];

    /** The holder's own intentions; archived ones only with ?archived=1. */
    public function index(): Response
    {
        $withArchived = $this->request->query('archived') === '1';
        $intentions = (new Intention($this->app->db()))->ownedBy($this->request->account()['id'], $withArchived);
        $help = (new HelpRequest($this->app->db()))->forIntentions(array_column($intentions, 'id'));
        return $this->page('Mes intentions', new IntentionsView($intentions, $help, $withArchived, Csrf::token($this->request->session)));
    }

    /** GET: the form. POST: checks and saves it. */
    public function new(): Response
    {
        if ($this->request->method === 'GET') {
            return $this->form([], []);
        }

        $calls = (new Call($this->app->db()))->choices();
        $types = (new ProjectType($this->app->db()))->options();
        $programs = (new FundingProgram($this->app->db()))->options();
        [$values, $errors] = $this->checkedForm($types, $programs, $calls);
        if ($errors !== []) {
            return $this->form($this->typedForm(), $errors, 422);
        }

        $account = $this->request->account();
        (new Intention($this->app->db()))->create($account['id'], (int) $account['institution_id'], $values, $this->app->clock()->now(), $this->auditLog());
        $this->request->session->flash('Intention enregistrée.');
        return $this->redirect(Url::to('intention', 'index'));
    }

    /** The intention's page, for whoever the policy lets read it; the action buttons only for whoever may work on it. */
    public function show(): Response
    {
        $id = $this->request->query('id', '');
        $intention = ctype_digit($id) ? (new Intention($this->app->db()))->details((int) $id) : null;
        if ($intention === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Cette intention n\'existe pas.'), 404);
        }
        if (!$this->can('intention.read', $intention)) {
            return $this->forbidden();
        }
        $db = $this->app->db();
        $view = new IntentionShowView(
            Csrf::token($this->request->session), $intention, (new FailureCause($db))->forIntention($intention['id']),
            (new HelpRequest($db))->forIntentions([$intention['id']])[$intention['id']] ?? [], (new StatusHistory($db))->forIntention($intention['id']),
            $this->can('intention.manage', $intention), $this->can('intention.declare'),
        );
        return $this->page($intention['title'], $view);
    }

    /** GET: the abandon form. POST: checks the causes and abandons. */
    public function abandon(): Response
    {
        $intention = $this->target();
        if ($intention instanceof Response) {
            return $intention;
        }
        if ($intention['status'] !== 'open') {
            return $this->conflict();
        }

        $causes = (new FailureCause($this->app->db()))->forAbandonment();
        if ($this->request->method === 'GET') {
            return $this->abandonForm($intention, $causes, [], null, '', '', []);
        }

        $chosen = $this->postedIds('causes');
        $primary = ctype_digit($this->request->input('primary', '')) ? (int) $this->request->input('primary') : null;
        $otherText = trim($this->request->input('other_text', ''));
        $note = trim($this->request->input('note', ''));
        $errors = $this->causeErrors($causes, $chosen, $primary, $otherText, $note);
        if ($errors !== []) {
            return $this->abandonForm($intention, $causes, $chosen, $primary, $otherText, $note, $errors, 422);
        }

        $chosenWithText = [];
        foreach ($chosen as $causeId) {
            $chosenWithText[$causeId] = $causes[$causeId]['is_other'] ? $otherText : null;
        }
        $done = (new Intention($this->app->db()))->abandon(
            $intention['id'], $chosenWithText, $primary, $note === '' ? null : $note,
            $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if (!$done) {
            return $this->conflict();
        }
        $this->request->session->flash('Intention abandonnée.');
        return $this->redirect($this->home());
    }

    /** Archives an intention. No cause is needed, and it works at any status. */
    public function archive(): Response
    {
        $intention = $this->target();
        if ($intention instanceof Response) {
            return $intention;
        }
        $done = (new Intention($this->app->db()))->archive(
            $intention['id'], $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if (!$done) {
            return $this->conflict();
        }
        $this->request->session->flash('Intention archivée.');
        return $this->redirect($this->home());
    }

    // ---------------------------------------------------------------

    /** Where an action ends: the holder's list, or the follow-up list for the manager standing in. */
    private function home(): string
    {
        return $this->can('project.declare') ? Url::to('intention', 'index') : Url::to('manager', 'followup');
    }

    /** The intention named by ?id=, or the 404 / 403 response when it does not exist / is not this holder's. */
    private function target(): array|Response
    {
        $id = $this->request->query('id', '');
        $intention = ctype_digit($id) ? (new Intention($this->app->db()))->find((int) $id) : null;
        if ($intention === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Cette intention n\'existe pas.'), 404);
        }
        return $this->can('intention.manage', $intention) ? $intention : $this->forbidden();
    }

    private function conflict(): Response
    {
        return $this->page('Erreur 409', new ErrorView(409, 'Cette intention n\'est plus dans l\'état attendu : elle a peut-être déjà été traitée.'), 409);
    }

    /**
     * Checks the declaration form. Returns the values to save and the
     * errors by field; the program follows the call when none was chosen.
     *
     * @param array<int, string> $types
     * @param array<int, string> $programs
     * @param array<int, array{program_id: int, label: string}> $calls
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function checkedForm(array $types, array $programs, array $calls): array
    {
        $errors = [];
        $title = trim($this->request->input('title', ''));
        $idea = trim($this->request->input('idea', ''));
        if ($title === '') {
            $errors['title'] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($title) > 255) {
            $errors['title'] = 'Le titre ne dépasse pas 255 caractères.';
        }
        if ($idea === '') {
            $errors['idea'] = 'Décrivez votre idée en quelques lignes.';
        } elseif (mb_strlen($idea) > 5000) {
            $errors['idea'] = 'La description ne dépasse pas 5000 caractères.';
        }

        $scope = $this->request->input('scope', '');
        if ($scope !== '' && !in_array($scope, self::SCOPES, true)) {
            $errors['scope'] = 'Choisissez une portée de la liste.';
        }
        $typeId = $this->optionalId('project_type_id', $types, $errors, 'Choisissez un type de la liste.');
        $programId = $this->optionalId('program_id', $programs, $errors, 'Choisissez un programme de la liste.');
        $callId = $this->optionalId('call_id', $calls, $errors, 'Choisissez un appel de la liste.');
        if ($callId !== null && !isset($errors['program_id'])) {
            $callProgram = $calls[$callId]['program_id'];
            if ($programId !== null && $programId !== $callProgram) {
                $errors['call_id'] = 'Cet appel n\'appartient pas au programme choisi.';
            }
            $programId ??= $callProgram;
        }

        return [[
            'title' => $title, 'idea' => $idea, 'scope' => $scope === '' ? null : $scope,
            'project_type_id' => $typeId, 'program_id' => $programId, 'call_id' => $callId,
        ], $errors];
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

    /** @return array<string, string> What the holder typed in the declaration form. */
    private function typedForm(): array
    {
        $typed = [];
        foreach (['title', 'idea', 'scope', 'project_type_id', 'program_id', 'call_id'] as $field) {
            $typed[$field] = $this->request->input($field, '');
        }
        return $typed;
    }

    /**
     * @param array<int, array{id: int, label: string, description: string, is_other: bool}> $causes Those valid for abandonment.
     * @param int[] $chosen
     * @return array<string, string>
     */
    private function causeErrors(array $causes, array $chosen, ?int $primary, string $otherText, string $note): array
    {
        $errors = [];
        $posted = $this->request->post['causes'] ?? [];
        if ($chosen === []) {
            $errors['causes'] = 'Choisissez au moins une cause d\'abandon.';
        } elseif (count($chosen) !== count((array) $posted)) {
            $errors['causes'] = 'Une des causes choisies n\'est pas valide.';
        } else {
            foreach ($chosen as $causeId) {
                if (!isset($causes[$causeId])) {
                    $errors['causes'] = 'Une des causes choisies ne s\'applique pas à l\'abandon d\'une intention.';
                    break;
                }
            }
        }
        if ($errors === []) {
            if ($primary === null || !in_array($primary, $chosen, true)) {
                $errors['primary'] = 'Désignez exactement une des causes choisies comme principale.';
            }
            foreach ($chosen as $causeId) {
                if ($causes[$causeId]['is_other'] && $otherText === '') {
                    $errors['other_text'] = 'Précisez l\'autre cause.';
                }
            }
        }
        if (mb_strlen($otherText) > 500) {
            $errors['other_text'] = 'Le texte de l\'autre cause ne dépasse pas 500 caractères.';
        }
        if (mb_strlen($note) > 2000) {
            $errors['note'] = 'La remarque ne dépasse pas 2000 caractères.';
        }
        return $errors;
    }

    /** @param array<string, string> $typed */
    private function form(array $typed, array $errors, int $status = 200): Response
    {
        $view = new IntentionFormView(
            Csrf::token($this->request->session),
            $typed,
            $errors,
            (new ProjectType($this->app->db()))->options(),
            (new FundingProgram($this->app->db()))->options(),
            (new Call($this->app->db()))->choices(),
        );
        return $this->page('Déclarer une intention', $view, $status);
    }

    private function abandonForm(array $intention, array $causes, array $chosen, ?int $primary, string $otherText, string $note, array $errors, int $status = 200): Response
    {
        $view = new IntentionAbandonView(Csrf::token($this->request->session), $intention, $causes, $chosen, $primary, $otherText, $note, $errors);
        return $this->page('Abandonner une intention', $view, $status);
    }
}
