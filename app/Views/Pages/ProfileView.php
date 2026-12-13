<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Account;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;

/** The profile form: identity (read-only), name, phone and a new password. Errors show under their field. */
final class ProfileView extends View
{
    /** @param array<string, string> $errors Messages by field name. */
    public function __construct(
        private string $csrfToken,
        private array $account,
        private string $fullName,
        private string $phone,
        private array $errors,
    ) {
    }

    public function render(): string
    {
        $e = $this->errors;
        return $this->fill(<<<'HTML'
<h1 class="h3 mb-1">Mon profil</h1>
<p class="text-body-secondary mb-4">{{username}} · {{role}} · {{email}}</p>
<form method="post" action="{{action}}" novalidate>
    {{csrf}}
    {{fullName}}
    {{phone}}
    <fieldset class="mt-4">
        <legend class="h6">Changer de mot de passe</legend>
        {{newPassword}}
        {{confirmation}}
    </fieldset>
    <hr class="my-4">
    {{currentPassword}}
    <button type="submit" class="btn btn-primary">Enregistrer</button>
</form>
HTML, [
            'username'        => $this->account['username'],
            'role'            => Account::roleLabel($this->account['role']),
            'email'           => $this->account['email'],
            'action'          => Url::to('profile', 'edit'),
            'csrf'            => new CsrfFieldView($this->csrfToken),
            'fullName'        => new FormFieldView('full_name', 'Nom complet', value: $this->fullName, error: $e['full_name'] ?? null,
                attributes: ['required' => true, 'maxlength' => 255, 'autocomplete' => 'name']),
            'phone'           => new FormFieldView('phone', 'Téléphone (facultatif)', 'tel', $this->phone, $e['phone'] ?? null,
                ['maxlength' => 32, 'autocomplete' => 'tel']),
            'newPassword'     => new FormFieldView('new_password', 'Nouveau mot de passe', 'password', error: $e['new_password'] ?? null,
                attributes: ['minlength' => 8, 'autocomplete' => 'new-password'],
                hint: 'Au moins 8 caractères. Laissez vide pour garder le mot de passe actuel.'),
            'confirmation'    => new FormFieldView('new_password_confirm', 'Confirmer le nouveau mot de passe', 'password',
                error: $e['new_password_confirm'] ?? null, attributes: ['autocomplete' => 'new-password']),
            'currentPassword' => new FormFieldView('current_password', 'Mot de passe actuel', 'password', error: $e['current_password'] ?? null,
                attributes: ['required' => true, 'autocomplete' => 'current-password'],
                hint: $e === [] ? 'Obligatoire pour enregistrer une modification.' : null),
        ]);
    }
}
