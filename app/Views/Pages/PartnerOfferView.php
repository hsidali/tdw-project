<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;

/** The partner that already exists, offered when creating a duplicate was refused. */
final class PartnerOfferView extends View
{
    /** @param array<string, mixed> $existing a row of the partner table */
    public function __construct(private string $csrfToken, private int $projectId, private array $existing, private string $role)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<form method="post" action="{{action}}" class="alert alert-warning">
    {{csrf}}
    <input type="hidden" name="partner_id" value="{{partnerId}}">
    <input type="hidden" name="role" value="{{role}}">
    <p class="mb-2">Ce partenaire existe déjà : <strong>{{name}}</strong> ({{city}}).</p>
    <button type="submit" class="btn btn-primary btn-sm">Ajouter {{name}} au projet</button>
</form>
HTML, [
            'action' => Url::to('project', 'partner_add', ['id' => $this->projectId]), 'csrf' => new CsrfFieldView($this->csrfToken),
            'partnerId' => $this->existing['id'], 'role' => $this->role,
            'name' => $this->existing['name'], 'city' => $this->existing['city'],
        ]);
    }
}
