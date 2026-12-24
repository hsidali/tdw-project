<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\Url;
use App\Core\View;

/** The band that invites visitors to sign up or log in, on the home page and the "how it works" page. */
final class InviteBandView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<section class="invite" aria-labelledby="invite-title">
    <div>
        <h2 id="invite-title" class="h3 mb-1">Vous portez un projet ?</h2>
        <p class="mb-0">Créez votre compte, confirmez votre adresse e-mail et déclarez où en est votre projet.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-light btn-lg" href="{{signup}}">Créer un compte</a>
        <a class="btn btn-outline-light btn-lg" href="{{login}}">Se connecter</a>
    </div>
</section>
HTML, ['signup' => Url::to('auth', 'signup'), 'login' => Url::to('auth', 'login')]);
    }
}
