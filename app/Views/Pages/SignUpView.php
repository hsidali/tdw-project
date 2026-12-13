<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;

/** The holder sign-up form. Typed values come back after an error, except the password. */
final class SignUpView extends View
{
    /**
     * @param array<int, string>    $institutions institution id => label
     * @param array<string, string> $values       what was typed, by field name
     * @param array<string, string> $errors       messages by field name
     */
    public function __construct(
        private string $csrfToken,
        private array $institutions,
        private array $values = [],
        private array $errors = [],
    ) {
    }

    public function render(): string
    {
        $v = $this->values;
        $e = $this->errors;
        return $this->fill(<<<'HTML'
<h1 class="h3 mb-1">Inscription</h1>
<p class="text-body-secondary mb-4">Créez votre compte de porteur. Un e-mail de confirmation vous sera envoyé.</p>
<form method="post" action="{{action}}" novalidate>
    {{csrf}}
    {{username}}
    {{email}}
    {{fullName}}
    {{password}}
    {{institution}}
    <button type="submit" class="btn btn-primary w-100">Créer mon compte</button>
</form>
<p class="mt-3 mb-0 text-center">Déjà un compte ? <a href="{{login}}">Se connecter</a></p>
HTML, [
            'action'      => Url::to('auth', 'signup'),
            'csrf'        => new CsrfFieldView($this->csrfToken),
            'username'    => new FormFieldView('username', "Nom d'utilisateur", value: $v['username'] ?? '', error: $e['username'] ?? null,
                attributes: ['required' => true, 'maxlength' => 50, 'autocomplete' => 'username', 'autocapitalize' => 'none'],
                hint: 'Lettres, chiffres, point, tiret et tiret bas (3 à 50 caractères).'),
            'email'       => new FormFieldView('email', 'Adresse e-mail', 'email', $v['email'] ?? '', $e['email'] ?? null,
                ['required' => true, 'maxlength' => 255, 'autocomplete' => 'email']),
            'fullName'    => new FormFieldView('full_name', 'Nom complet', value: $v['full_name'] ?? '', error: $e['full_name'] ?? null,
                attributes: ['required' => true, 'maxlength' => 255, 'autocomplete' => 'name']),
            'password'    => new FormFieldView('password', 'Mot de passe', 'password', error: $e['password'] ?? null,
                attributes: ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'],
                hint: 'Au moins 8 caractères.'),
            'institution' => new SelectFieldView('institution_id', 'Établissement', $this->institutions, $v['institution_id'] ?? null,
                $e['institution_id'] ?? null),
            'login'       => Url::to('auth', 'login'),
        ]);
    }
}
