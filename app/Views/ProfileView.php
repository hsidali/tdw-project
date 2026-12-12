<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\Url;
use App\Core\View;
use App\Models\Account;

/** The profile form: identity (read-only), name, phone and a new password. */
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
        return $this->fill(<<<'HTML'
<section class="card narrow">
    <h1>Mon profil</h1>
    <p class="muted">{{username}} · {{role}} · {{email}}</p>
    {{errors}}
    <form method="post" action="{{action}}">
        {{csrf}}
        <label for="full_name">Nom complet</label>
        <input type="text" id="full_name" name="full_name" value="{{fullName}}" required maxlength="255" autocomplete="name">
        <label for="phone">Téléphone (facultatif)</label>
        <input type="text" id="phone" name="phone" value="{{phone}}" maxlength="32" autocomplete="tel">
        <label for="new_password">Nouveau mot de passe (laisser vide pour le garder)</label>
        <input type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password">
        <label for="new_password_confirm">Confirmer le nouveau mot de passe</label>
        <input type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password">
        <label for="current_password">Mot de passe actuel (obligatoire pour enregistrer)</label>
        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
        <button type="submit">Enregistrer</button>
    </form>
</section>
HTML, [
            'username' => $this->account['username'],
            'role'     => Account::roleLabel($this->account['role']),
            'email'    => $this->account['email'],
            'errors'   => array_map(fn(string $m) => new AlertView('error', $m), array_values($this->errors)),
            'action'   => Url::to('profile', 'edit'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
            'fullName' => $this->fullName,
            'phone'    => $this->phone,
        ]);
    }
}
