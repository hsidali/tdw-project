<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Call;
use App\Models\FundingProgram;
use App\Models\Setting;
use App\Views\Pages\CallFormView;
use App\Views\Pages\OpenCallsView;

final class CallController extends Controller
{
    /** Public page: the calls still open today, by the application's clock. */
    public function open(): Response
    {
        $now = $this->app->clock()->now();
        $calls = (new Call($this->app->db()))->openOn($now);
        $intro = (new Setting($this->app->db()))->get('open_calls_intro');
        return $this->page('Appels ouverts', new OpenCallsView($intro, $calls, $now));
    }

    /** GET: the form. POST: checks it and creates the call (manager only: ability 'call.create'). */
    public function new(): Response
    {
        if ($this->request->method === 'GET') {
            return $this->form(['year' => $this->app->clock()->now()->format('Y')], []);
        }

        // The same checks as the admin's form, on the fields this one asks.
        $calls = new Call($this->app->db());
        $typed = [];
        foreach (['program_id', 'title', 'year', 'opens_at', 'deadline'] as $field) {
            $typed[$field] = trim($this->request->input($field, ''));
        }
        [$values, $errors] = $calls->check($typed);
        if ($errors !== []) {
            return $this->form($typed, $errors, 422);
        }

        $calls->add($values, $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog());
        $this->request->session->flash('Appel créé.');
        return $this->redirect(Url::to('call', 'open'));
    }

    /** @param array<string, string> $typed */
    private function form(array $typed, array $errors, int $status = 200): Response
    {
        $view = new CallFormView(Csrf::token($this->request->session), $typed, $errors, (new FundingProgram($this->app->db()))->options());
        return $this->page('Créer un appel', $view, $status);
    }
}
