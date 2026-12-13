<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Ui\AlertView;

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
<h1 class="h3 mb-4">Connexion</h1>
{{error}}
<form method="post" action="{{action}}">
    {{csrf}}
    {{username}}
    {{password}}
    <button type="submit" class="btn btn-primary w-100">Se connecter</button>
</form>
<p class="mt-3 mb-0 text-center">Pas encore de compte ? <a href="{{signup}}">S'inscrire</a></p>
HTML, [
            'error'    => $this->error === null ? [] : new AlertView('error', $this->error),
            'action'   => Url::to('auth', 'login'),
            'signup'   => Url::to('auth', 'signup'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
            'username' => new FormFieldView('username', "Nom d'utilisateur", value: $this->username,
                attributes: ['required' => true, 'autocomplete' => 'username', 'autocapitalize' => 'none']),
            'password' => new FormFieldView('password', 'Mot de passe', 'password',
                attributes: ['required' => true, 'autocomplete' => 'current-password']),
        ]);
    }
}
