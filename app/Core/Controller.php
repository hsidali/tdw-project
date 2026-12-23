<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\AuditLog;
use App\Models\Field;
use App\Views\Pages\ErrorView;

/** Base class of every controller. Controllers hold no SQL and no HTML. */
abstract class Controller
{
    public function __construct(
        protected Application $app,
        protected Request $request,
    ) {
    }

    /** A full page: the given view inside the shared layout. */
    protected function page(string $title, View $content, int $status = 200): Response
    {
        return $this->app->page($this->request, $title, $content, $status);
    }

    /** A piece of a page, without the layout: what an Ajax request puts into the page. */
    protected function fragment(View $view): Response
    {
        return Response::html($view->render());
    }

    protected function redirect(string $url): Response
    {
        return Response::redirect($url);
    }

    /** The 403 page, for a record the policy refuses to this account. */
    protected function forbidden(): Response
    {
        return $this->page('Erreur 403', new ErrorView(403, "Vous n'avez pas accès à cette page."), 403);
    }

    /** Asks the access policy whether the logged-in account may do $ability (on $record). */
    protected function can(string $ability, ?array $record = null): bool
    {
        return $this->app->policy()->allows($this->request->account(), $ability, $record);
    }

    /**
     * The institution this account's lists and statistics are limited to, from
     * the account and never from the request; null for the whole country.
     */
    protected function ownInstitutionOnly(): ?int
    {
        return $this->can('national.read') ? null : (int) $this->request->account()['institution_id'];
    }

    /** The page of a list asked with ?page=, 1 when it is missing or meaningless. */
    protected function pageNumber(): int
    {
        $page = $this->request->query('page', '');
        return ctype_digit($page) ? (int) $page : 1;
    }

    /** The record asked with ?id=; 0, which no record has, when it is missing or meaningless. */
    protected function recordId(): int
    {
        $id = $this->request->query('id', '');
        return ctype_digit($id) ? (int) $id : 0;
    }

    /** The audit-log recorder for this request. Every write records itself through it. */
    protected function auditLog(): AuditLog
    {
        return $this->app->auditLog($this->request);
    }

    /**
     * What a record form sent, trimmed.
     *
     * @param Field[] $fields
     * @return array<string, string> by field name
     */
    protected function typedFields(array $fields): array
    {
        $typed = [];
        foreach ($fields as $field) {
            $typed[$field->name] = trim($this->request->input($field->name, ''));
        }
        return $typed;
    }

    /** The distinct ids posted as `$field[]`, in order; anything that is not a whole number is dropped. */
    protected function postedIds(string $field): array
    {
        $posted = $this->request->post[$field] ?? [];
        $ids = [];
        foreach (is_array($posted) ? $posted : [] as $value) {
            if (is_string($value) && ctype_digit($value)) {
                $ids[(int) $value] = (int) $value;
            }
        }
        return array_values($ids);
    }
}
