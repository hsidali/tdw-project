<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Partner;
use App\Models\ProjectPartner;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;

/** The two forms of the partners page: add one found by search, or create a new one. */
final class PartnerFormsView extends View
{
    /**
     * @param array<int, string>    $countries id => name
     * @param array<string, string> $typed     What the holder typed in the create form.
     */
    public function __construct(private string $csrfToken, private int $projectId, private array $countries, private array $typed, private bool $openCreate)
    {
    }

    public function render(): string
    {
        $t = $this->typed;
        $roles = ProjectPartner::ROLES;
        return $this->fill(<<<'HTML'
<h2 class="h5">Ajouter un partenaire</h2>
<form method="post" action="{{addAction}}" id="partner-add" data-url="{{searchUrl}}" novalidate>
    {{csrf}}
    <input type="hidden" name="partner_id" value="">
    <div class="row">
        <div class="col-md-4">{{searchCountry}}</div>
        <div class="col-md-8">
            <label class="form-label" for="partner-q">Nom du partenaire</label>
            <input class="form-control" id="partner-q" name="q" type="text" autocomplete="off" aria-describedby="partner-chosen">
            <ul class="list-group mt-1" id="partner-matches"></ul>
            <p class="form-text" id="partner-chosen" aria-live="polite">Tapez quelques lettres, puis choisissez un partenaire dans la liste.</p>
        </div>
    </div>
    {{role}}
    <button type="submit" class="btn btn-primary">Ajouter au projet</button>
</form>
<details class="mt-4"{{open}}>
    <summary>Le partenaire n'est pas dans la liste ? Le créer</summary>
    <form method="post" action="{{createAction}}" class="mt-3" novalidate>
        {{csrf}}
        {{name}}
        <div class="row">
            <div class="col-md-6">{{country}}</div>
            <div class="col-md-6">{{city}}</div>
        </div>
        <div class="row">
            <div class="col-md-6">{{type}}</div>
            <div class="col-md-6">{{website}}</div>
        </div>
        {{newRole}}
        <button type="submit" class="btn btn-primary">Créer et ajouter au projet</button>
    </form>
</details>
HTML, [
            'addAction'    => Url::to('project', 'partner_add', ['id' => $this->projectId]),
            'createAction' => Url::to('project', 'partner_create', ['id' => $this->projectId]),
            'searchUrl'    => Url::to('partner', 'search'),
            'csrf'         => new CsrfFieldView($this->csrfToken),
            'searchCountry' => new SelectFieldView('country_id', 'Pays', $this->countries, null, null, false, [], 'Tous les pays'),
            'role'         => new SelectFieldView('role', 'Rôle', $roles, 'partner', null, true, [], null),
            'open'         => $this->openCreate ? ' open' : '',
            'name'         => new FormFieldView('name', 'Nom', value: $t['name'] ?? '', attributes: ['required' => true, 'maxlength' => 255], id: 'new-name'),
            'country'      => new SelectFieldView('country_create', 'Pays', $this->countries, $t['country_create'] ?? null),
            'city'         => new FormFieldView('city', 'Ville', value: $t['city'] ?? '', attributes: ['required' => true, 'maxlength' => 100], id: 'new-city'),
            'type'         => new SelectFieldView('type', 'Type', Partner::TYPES, $t['type'] ?? null),
            'website'      => new FormFieldView('website', 'Site web (facultatif)', 'url', $t['website'] ?? '', attributes: ['maxlength' => 255], id: 'new-website'),
            'newRole'      => new SelectFieldView('new_role', 'Rôle', $roles, $t['new_role'] ?? 'partner', null, true, [], null),
        ]);
    }
}
