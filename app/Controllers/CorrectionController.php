<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\QueryString;
use App\Core\Response;
use App\Core\Url;
use App\Models\FailureCause;
use App\Models\Project;
use App\Models\ProjectLifecycle;
use App\Views\Pages\CorrectionFormView;
use App\Views\Pages\ErrorView;

/** The superadmin corrects a project (?id=) after a mistake nobody else can undo. The rules are in ProjectLifecycle::correct(). */
final class CorrectionController extends Controller
{
    /** GET: the form, filled with the project as it is. POST: checks it and corrects the project. */
    public function new(): Response
    {
        $project = (new Project($this->app->db()))->find($this->recordId());
        if ($project === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Ce projet n\'existe pas.'), 404);
        }
        if ($project['archived_at'] !== null) {
            return $this->page('Erreur 409', new ErrorView(409, ProjectLifecycle::ARCHIVED), 409);
        }
        if ($this->request->method === 'GET') {
            $refusal = (new FailureCause($this->app->db()))->refusalOf($project['id']);
            return $this->form($project, [
                'status' => $project['status'], 'submitted_at' => (string) $project['submitted_at'], 'decision_date' => (string) $project['decision_date'],
                'causes' => array_keys($refusal['causes']), 'primary' => (string) $refusal['primary'], 'other_text' => implode('', $refusal['causes']), 'reason' => '',
            ], null);
        }

        $typed = ['causes' => $this->postedIds('causes')];
        foreach (['status', 'submitted_at', 'decision_date', 'primary', 'other_text', 'reason'] as $field) {
            $typed[$field] = trim($this->request->input($field, ''));
        }
        $days = new QueryString($this->request->post);
        $error = (new ProjectLifecycle($this->app->db()))->correct(
            $project['id'],
            ['status' => $typed['status'], 'submitted_at' => $days->day('submitted_at'), 'decision_date' => $days->day('decision_date')],
            $typed['causes'], ctype_digit($typed['primary']) ? (int) $typed['primary'] : null, $typed['other_text'], $typed['reason'],
            $this->app->clock()->now(), $this->request->account()['id'], $this->auditLog(),
        );
        if ($error !== null) {
            return $this->form($project, $typed, $error, 422);
        }
        $this->request->session->flash('Projet corrigé.');
        return $this->redirect(Url::to('project', 'show', ['id' => $project['id']]));
    }

    private function form(array $project, array $typed, ?string $error, int $status = 200): Response
    {
        $view = new CorrectionFormView(
            Csrf::token($this->request->session), $project, $typed, (new FailureCause($this->app->db()))->forContext('refusal'),
            $error, $this->app->clock()->now()->format('Y-m-d'),
        );
        return $this->page('Corriger un projet', $view, $status);
    }
}
