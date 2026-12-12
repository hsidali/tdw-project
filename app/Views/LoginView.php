<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\Url;
use App\Core\View;

/** The login form, with the username kept and the error shown after a refused attempt. */
final class LoginView extends View
{
    public function __construct(
        private string $csrfToken,
        private string $username = '',
        private ?string $error = null,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<section class="card narrow">
    <h1>Connexion</h1>
    {{error}}
    <form method="post" action="{{action}}">
        {{csrf}}
        <label for="username">Nom d'utilisateur</label>
        <input type="text" id="username" name="username" value="{{username}}" required autocomplete="username">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <button type="submit">Se connecter</button>
    </form>
</section>
HTML, [
            'error'    => $this->error === null ? [] : new AlertView('error', $this->error),
            'action'   => Url::to('auth', 'login'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
            'username' => $this->username,
        ]);
    }
}
