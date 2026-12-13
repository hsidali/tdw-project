<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\HelpRequest;
use App\Models\Intention;
use App\Models\Project;
use App\Views\Pages\ErrorView;
use App\Views\Pages\HelpRequestFormView;
use App\Views\Pages\HelpRequestsView;

/**
 * Help requests. A holder asks for help on one of their own intentions or
 * projects ('help/new', ability 'project.declare', then the record check
 * 'intention.manage' / 'project.manage'). The manager lists and moves forward
 * the requests of their institution ('help/index' and 'help/update', ability
 * 'institution.manage', then the record check 'help.handle').
 */
final class HelpController extends Controller
{
    /** GET: the form, on ?intention=ID or ?project=ID. POST: checks and saves it. */
    public function new(): Response
    {
        $parent = $this->parent();
        if ($parent instanceof Response) {
            return $parent;
        }
        [$kind, $record] = $parent;

        $typed = ['help_need' => $this->request->input('help_need', ''), 'message' => trim($this->request->input('message', ''))];
        if ($this->request->method === 'GET') {
            return $this->form($kind, $record, [], null);
        }

        $error = (new HelpRequest($this->app->db()))->create(
            $this->request->account()['id'], (int) $record['institution_id'],
            $kind === 'intention' ? $record['id'] : null, $kind === 'project' ? $record['id'] : null,
            $typed['help_need'], $typed['message'], $this->app->clock()->now(), $this->auditLog(),
        );
        if ($error !== null) {
            return $this->form($kind, $record, $typed, $error, 422);
        }
        $this->request->session->flash('Demande d\'aide envoyée.');
        return $this->redirect($this->backUrl($kind, $record));
    }

    /** The institution's requests, only those of ?status= when it names a status. */
    public function index(): Response
    {
        return $this->listPage(null);
    }

    /** Moves one request forward: ?id=, status (contacted or closed) and an optional note. */
    public function update(): Response
    {
        $request = (new HelpRequest($this->app->db()))->find(ctype_digit($this->request->query('id', '')) ? (int) $this->request->query('id') : 0);
        if ($request === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Cette demande n\'existe pas.'), 404);
        }
        if (!$this->can('help.handle', $request)) {
            return $this->forbidden();
        }

        $status = $this->request->input('status', '');
        $note = trim($this->request->input('note', ''));
        if (!in_array($status, HelpRequest::TARGETS, true)) {
            return $this->listPage('Choisissez « contactée » ou « clôturée ».', 422);
        }
        if (mb_strlen($note) > 1000) {
            return $this->listPage('La note ne dépasse pas 1000 caractères.', 422);
        }
        $done = (new HelpRequest($this->app->db()))->advance(
            $request['id'], $status, $note === '' ? null : $note, $this->app->clock()->now(), $this->auditLog(),
        );
        if (!$done) {
            return $this->page('Erreur 409', new ErrorView(409, 'Cette demande n\'est plus dans l\'état attendu : elle a peut-être déjà été traitée.'), 409);
        }
        $this->request->session->flash('Demande mise à jour.');
        return $this->redirect(Url::to('help', 'index'));
    }

    // ---------------------------------------------------------------

    /**
     * The one parent named by ?intention= or ?project=, as [kind, record]; the
     * 404 / 403 / 409 response when none or both are named, it does not exist,
     * is not this holder's, or no longer takes help requests.
     *
     * @return array{0: string, 1: array<string, mixed>}|Response
     */
    private function parent(): array|Response
    {
        $intentionId = $this->request->query('intention', '');
        $projectId = $this->request->query('project', '');
        if (($intentionId === '') === ($projectId === '')) {
            return $this->page('Erreur 404', new ErrorView(404, 'Une demande d\'aide porte sur une intention ou sur un projet.'), 404);
        }
        $kind = $intentionId !== '' ? 'intention' : 'project';
        $id = $intentionId !== '' ? $intentionId : $projectId;
        $record = ctype_digit($id)
            ? ($kind === 'intention' ? new Intention($this->app->db()) : new Project($this->app->db()))->find((int) $id)
            : null;
        if ($record === null) {
            return $this->page('Erreur 404', new ErrorView(404, $kind === 'intention' ? 'Cette intention n\'existe pas.' : 'Ce projet n\'existe pas.'), 404);
        }
        if (!$this->can($kind . '.manage', $record)) {
            return $this->forbidden();
        }
        $allowed = $kind === 'intention' ? HelpRequest::allowedOnIntention($record) : HelpRequest::allowedOnProject($record);
        if (!$allowed) {
            return $this->page('Erreur 409', new ErrorView(409, $kind === 'intention' ? 'Cette intention ne prend plus de demande d\'aide.' : 'Ce projet ne prend plus de demande d\'aide.'), 409);
        }
        return [$kind, $record];
    }

    private function backUrl(string $kind, array $record): string
    {
        return $kind === 'intention' ? Url::to('intention', 'index') : Url::to('project', 'show', ['id' => $record['id']]);
    }

    /** @param array<string, string> $typed */
    private function form(string $kind, array $record, array $typed, ?string $error, int $status = 200): Response
    {
        $view = new HelpRequestFormView(
            Csrf::token($this->request->session),
            Url::to('help', 'new', [$kind => $record['id']]),
            $record['title'], $typed, $error, $this->backUrl($kind, $record),
        );
        return $this->page('Demander de l\'aide', $view, $status);
    }

    private function listPage(?string $error, int $status = 200): Response
    {
        $filter = $this->request->query('status', '');
        $filter = in_array($filter, ['open', 'contacted', 'closed'], true) ? $filter : '';
        $requests = (new HelpRequest($this->app->db()))->forInstitution($this->request->account()['institution_id'], $filter === '' ? null : $filter);
        return $this->page('Demandes d\'aide', new HelpRequestsView(Csrf::token($this->request->session), $requests, $filter, $error), $status);
    }
}
