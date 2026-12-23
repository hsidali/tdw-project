<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\OtherCallNames;
use App\Models\OtherCauseTexts;
use App\Models\OtherEntries;
use App\Views\Pages\ErrorView;
use App\Views\Pages\OtherGroupView;
use App\Views\Pages\OtherListView;
use App\Views\Pages\RecordFormView;

/** The review of what holders typed under "Other": ?kind= says which texts, ?group= is one group of them. */
final class OtherController extends Controller
{
    private const MODELS = ['call' => OtherCallNames::class, 'cause' => OtherCauseTexts::class];

    public function index(): Response
    {
        $model = $this->model();
        if ($model === null) {
            return $this->notFound();
        }
        $tabs = array_map(fn(string $class) => $class::TITLE, self::MODELS);
        return $this->page('Saisies « Autre »', new OtherListView($tabs, $this->kind(), $model::CONTEXT_HEADING, $model->list($this->pageNumber())));
    }

    /** GET: the group, with the form of a new reference record filled from it. POST: creates the record and links the group to it. */
    public function create(): Response
    {
        $model = $this->model();
        $group = $model?->group($this->request->query('group', ''));
        if ($group === null) {
            return $this->notFound();
        }
        if ($this->request->method === 'GET') {
            return $this->groupPage($model, $group, $model->prefill($group), []);
        }
        $typed = $this->typedFields($model->reference()->fields());
        $done = $model->create($group, $typed, $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog());
        return isset($done['errors']) ? $this->groupPage($model, $group, $typed, $done['errors']) : $this->done('Élément créé', $done);
    }

    /** Links the group to a reference record that exists already. */
    public function link(): Response
    {
        $model = $this->model();
        $group = $model?->group($this->request->query('group', ''));
        if ($group === null) {
            return $this->notFound();
        }
        $target = $this->request->input('target', '');
        $done = ctype_digit($target) ? $model->link($group, (int) $target, $this->auditLog()) : null;
        return $done === null
            ? $this->groupPage($model, $group, $model->prefill($group), [], 'Choisissez un élément de la liste.')
            : $this->done('Rattachement fait', $done);
    }

    // ---------------------------------------------------------------

    private function kind(): string
    {
        return $this->request->query('kind', 'call');
    }

    private function model(): ?OtherEntries
    {
        $class = self::MODELS[$this->kind()] ?? null;
        return $class === null ? null : new $class($this->app->db());
    }

    /**
     * @param array<string, string> $typed
     * @param array<string, string> $errors    of the form of a new record
     * @param string|null           $linkError of the choice of an existing one
     */
    private function groupPage(OtherEntries $model, array $group, array $typed, array $errors, ?string $linkError = null): Response
    {
        $csrf = Csrf::token($this->request->session);
        $params = ['kind' => $this->kind(), 'group' => $group['id']];
        $title = "«\u{A0}" . $group['text'] . "\u{A0}»";
        return $this->page($title, new RecordFormView(
            $title . ' : ajouter à la liste', $csrf, Url::to('other', 'create', $params), Url::to('other', 'index', ['kind' => $this->kind()]),
            $model->reference()->fields(), $typed, $errors,
            new OtherGroupView($csrf, Url::to('other', 'link', $params), $group, $model::CONTEXT_HEADING, $model->targets($group), $linkError),
            OtherGroupView::confirm('Ajouter cet élément et y rattacher ces dossiers ?'),
        ), $errors === [] && $linkError === null ? 200 : 422);
    }

    /** @param array{linked: int, left: int} $done */
    private function done(string $what, array $done): Response
    {
        $message = $what . ' : ' . $done['linked'] . ($done['linked'] > 1 ? ' dossiers rattachés' : ' dossier rattaché');
        if ($done['left'] > 0) {
            $message .= ', ' . $done['left'] . ($done['left'] > 1 ? ' laissés tels quels' : ' laissé tel quel') . ' (programme ou situation différente)';
        }
        $this->request->session->flash($message . '.');
        return $this->redirect(Url::to('other', 'index', ['kind' => $this->kind()]));
    }

    private function notFound(): Response
    {
        return $this->page('Erreur 404', new ErrorView(404, 'Ce groupe n\'existe pas ou n\'existe plus.'), 404);
    }
}
