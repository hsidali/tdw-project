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
use DateTimeImmutable;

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

        $programs = (new FundingProgram($this->app->db()))->options();
        $typed = [];
        foreach (['program_id', 'title', 'year', 'opens_at', 'deadline'] as $field) {
            $typed[$field] = trim($this->request->input($field, ''));
        }
        $errors = [];
        if (!ctype_digit($typed['program_id']) || !isset($programs[(int) $typed['program_id']])) {
            $errors['program_id'] = 'Choisissez un programme de la liste.';
        }
        if ($typed['title'] === '') {
            $errors['title'] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($typed['title']) > 255) {
            $errors['title'] = 'Le titre ne dépasse pas 255 caractères.';
        }
        if (!ctype_digit($typed['year']) || (int) $typed['year'] < 2000 || (int) $typed['year'] > 2100) {
            $errors['year'] = 'L\'année est comprise entre 2000 et 2100.';
        }
        $opens = $this->optionalDate($typed['opens_at'], 'opens_at', 'La date d\'ouverture', $errors);
        $deadline = $this->optionalDate($typed['deadline'], 'deadline', 'La date limite', $errors);
        if ($opens !== null && $deadline !== null && $deadline < $opens) {
            $errors['deadline'] = 'La date limite ne peut pas précéder la date d\'ouverture.';
        }
        if ($errors !== []) {
            return $this->form($typed, $errors, 422);
        }

        (new Call($this->app->db()))->create(
            (int) $typed['program_id'], $typed['title'], (int) $typed['year'], $opens, $deadline,
            $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog(),
        );
        $this->request->session->flash('Appel créé.');
        return $this->redirect(Url::to('call', 'open'));
    }

    /** A date typed as YYYY-MM-DD, null when empty; an error when it is not a real date. */
    private function optionalDate(string $value, string $field, string $name, array &$errors): ?string
    {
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

    /** @param array<string, string> $typed */
    private function form(array $typed, array $errors, int $status = 200): Response
    {
        $view = new CallFormView(Csrf::token($this->request->session), $typed, $errors, (new FundingProgram($this->app->db()))->options());
        return $this->page('Créer un appel', $view, $status);
    }
}
