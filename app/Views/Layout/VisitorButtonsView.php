<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\Url;
use App\Core\View;

/** The end of a visitor's bar: the theme button, sign up and log in. */
final class VisitorButtonsView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="bar-tools">
    {{theme}}
    <a class="btn btn-outline-primary" href="{{signup}}">Inscription</a>
    <a class="btn btn-primary" href="{{login}}">Connexion</a>
</div>
HTML, ['theme' => new ThemeButtonView(), 'signup' => Url::to('auth', 'signup'), 'login' => Url::to('auth', 'login')]);
    }
}
