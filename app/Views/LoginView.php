<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\Url;
use App\Core\View;

final class LoginView extends View
{
    public function __construct(private string $csrfToken)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<section class="card narrow">
    <h1>Connexion</h1>
    <form method="post" action="{{action}}">
        {{csrf}}
        <label for="username">Nom d'utilisateur</label>
        <input type="text" id="username" name="username" required autocomplete="username">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <button type="submit">Se connecter</button>
    </form>
</section>
HTML, ['action' => Url::to('auth', 'login'), 'csrf' => new CsrfFieldView($this->csrfToken)]);
    }
}
