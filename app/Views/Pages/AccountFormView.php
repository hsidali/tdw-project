<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Account;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\PageHeaderView;

/** The form of a new manager or ministry account. Typed values come back after an error, except the password. */
final class AccountFormView extends View
{
    /**
     * @param array<int, string>    $institutions id => label
     * @param array<string, string> $typed
     * @param array<string, string> $errors messages by field name
     */
    public function __construct(private string $csrfToken, private array $institutions, private array $typed, private array $errors)
    {
    }

    public function render(): string
    {
        $t = $this->typed;
        $e = $this->errors;
        $roles = [];
        foreach (Account::CREATED_ROLES as $role) {
            $roles[$role] = Account::roleLabel($role);
        }
        return $this->fill(<<<'HTML'
{{header}}
<form method="post" action="{{action}}" novalidate>
    {{csrf}}{{fields}}
    <div class="d-flex gap-2"><button type="submit" class="btn btn-primary">Créer le compte</button>{{cancel}}</div>
</form>
HTML, [
            'header' => new PageHeaderView('Créer un compte'),
            'action' => Url::to('account', 'new'),
            'csrf'   => new CsrfFieldView($this->csrfToken),
            'fields' => [
                new SelectFieldView('role', 'Rôle', $roles, $t['role'] ?? null, $e['role'] ?? null),
                new SelectFieldView('institution_id', 'Établissement (pour un gestionnaire)', $this->institutions, $t['institution_id'] ?? null, $e['institution_id'] ?? null, required: false),
                new FormFieldView('full_name', 'Nom complet', value: $t['full_name'] ?? '', error: $e['full_name'] ?? null, attributes: ['required' => true, 'maxlength' => 255]),
                new FormFieldView('username', 'Nom d\'utilisateur', value: $t['username'] ?? '', error: $e['username'] ?? null,
                    attributes: ['required' => true, 'maxlength' => 50, 'autocapitalize' => 'none', 'autocomplete' => 'off'], hint: 'Lettres, chiffres, point, tiret et tiret bas (3 à 50 caractères).'),
                new FormFieldView('email', 'Adresse e-mail', 'email', $t['email'] ?? '', $e['email'] ?? null, ['required' => true, 'maxlength' => 255, 'autocomplete' => 'off']),
                new FormFieldView('password', 'Premier mot de passe', 'password', error: $e['password'] ?? null,
                    attributes: ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'], hint: 'Au moins 8 caractères. Le titulaire pourra le changer dans son profil.'),
            ],
            'cancel' => new ButtonLinkView(Url::to('account', 'index'), 'Annuler', 'btn btn-outline-secondary'),
        ]);
    }
}
