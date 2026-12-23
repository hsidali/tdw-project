<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Call;
use App\Models\Country;
use App\Models\FailureCause;
use App\Models\FundingProgram;
use App\Models\Institution;
use App\Models\ProjectType;
use App\Models\ReferenceModel;
use App\Models\Region;
use App\Models\Wilaya;
use App\Views\Pages\ErrorView;
use App\Views\Pages\LogoFormView;
use App\Views\Pages\RecordFormView;
use App\Views\Pages\ReferenceListView;

/**
 * The administration of the reference tables: one list, one form and one
 * delete button for all of them. ?table= says which one; everything that
 * differs between tables is in its model (see ReferenceModel).
 */
final class ReferenceController extends Controller
{
    /** ?table= => its model, in the order of the tabs. */
    private const TABLES = [
        'institution' => Institution::class,
        'region' => Region::class,
        'wilaya' => Wilaya::class,
        'country' => Country::class,
        'program' => FundingProgram::class,
        'call' => Call::class,
        'type' => ProjectType::class,
        'cause' => FailureCause::class,
    ];

    public function index(): Response
    {
        $model = $this->model();
        return $model === null ? $this->notFound() : $this->listPage($model);
    }

    /** GET: an empty form. POST: checks it and adds the record. */
    public function new(): Response
    {
        $model = $this->model();
        if ($model === null) {
            return $this->notFound();
        }
        if ($this->request->method === 'GET') {
            return $this->form($model, null, [], []);
        }
        $typed = $this->typed($model);
        [$values, $errors] = $model->check($typed);
        if ($errors !== []) {
            return $this->form($model, null, $typed, $errors, 422);
        }
        $model->add($values, $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog());
        return $this->done('Élément ajouté : ' . $values[$model::LABEL] . '.');
    }

    /** GET: the form filled with the record. POST: checks it and saves it. */
    public function edit(): Response
    {
        $model = $this->model();
        $record = $model?->find($this->recordId());
        if ($record === null) {
            return $this->notFound();
        }
        if ($this->request->method === 'GET') {
            return $this->form($model, $record, array_map('strval', $record), []);
        }
        $typed = $this->typed($model);
        [$values, $errors] = $model->check($typed, $record['id']);
        if ($errors !== []) {
            return $this->form($model, $record, $typed, $errors, 422);
        }
        $model->change($record['id'], $values, $this->auditLog());
        return $this->done('Élément enregistré : ' . $values[$model::LABEL] . '.');
    }

    /** Deletes a record logically. Refused while it is in use: the list comes back saying why, with "deactivate" where the table has it. */
    public function delete(): Response
    {
        $model = $this->model();
        $record = $model?->find($this->recordId());
        if ($record === null) {
            return $this->notFound();
        }
        $refusal = $model->remove($record['id'], $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog());
        if ($refusal !== null) {
            return $this->listPage($model, $record, $refusal);
        }
        return $this->done('Élément supprimé : ' . $record[$model::LABEL] . '.');
    }

    public function activate(): Response
    {
        return $this->setActive(true);
    }

    public function deactivate(): Response
    {
        return $this->setActive(false);
    }

    // ---------------------------------------------------------------

    private function setActive(bool $active): Response
    {
        $model = $this->model();
        $record = $model?->find($this->recordId());
        if ($record === null || !$model::CAN_DEACTIVATE) {
            return $this->notFound();
        }
        $model->setActive($record['id'], $active, $this->auditLog());
        return $this->done(($active ? 'Élément réactivé : ' : 'Élément désactivé : ') . $record[$model::LABEL] . '.');
    }

    private function table(): string
    {
        return $this->request->query('table', array_key_first(self::TABLES));
    }

    private function model(): ?ReferenceModel
    {
        $class = self::TABLES[$this->table()] ?? null;
        return $class === null ? null : new $class($this->app->db());
    }

    /** @return array<string, string> what the form sent, by field name */
    private function typed(ReferenceModel $model): array
    {
        $typed = [];
        foreach ($model->fields() as $field) {
            $typed[$field->name] = trim($this->request->input($field->name, ''));
        }
        return $typed;
    }

    /** The list; with the record whose deletion was refused and the reason, when there is one. */
    private function listPage(ReferenceModel $model, ?array $kept = null, string $reason = ''): Response
    {
        $tabs = array_map(fn(string $class) => $class::TITLE, self::TABLES);
        return $this->page($model::TITLE, new ReferenceListView(
            Csrf::token($this->request->session), $tabs, $this->table(), $model::class, $model->fields(), $model->list($this->pageNumber()), $kept, $reason,
        ), $kept === null ? 200 : 409);
    }

    private function form(ReferenceModel $model, ?array $record, array $typed, array $errors, int $status = 200): Response
    {
        $title = $record === null ? $model::SINGULAR . ' : ajouter' : $model::SINGULAR . ' : ' . $record[$model::LABEL];
        $params = ['table' => $this->table()];
        return $this->page($title, new RecordFormView(
            $title, Csrf::token($this->request->session),
            $record === null ? Url::to('reference', 'new', $params) : Url::to('reference', 'edit', $params + ['id' => $record['id']]),
            Url::to('reference', 'index', $params), $model->fields(), $typed, $errors,
            $record !== null && $model::LOGO_KIND !== null
                ? new LogoFormView(Csrf::token($this->request->session), $model::LOGO_KIND, $record['id'], $record['logo_path']) : null,
        ), $status);
    }

    private function done(string $message): Response
    {
        $this->request->session->flash($message);
        return $this->redirect(Url::to('reference', 'index', ['table' => $this->table()]));
    }

    private function notFound(): Response
    {
        return $this->page('Erreur 404', new ErrorView(404, 'Cet élément n\'existe pas.'), 404);
    }
}
