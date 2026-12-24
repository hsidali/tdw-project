<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** Around the login and sign-up forms: on a wide screen, what an account is for, beside the form. */
final class AuthPageView extends View
{
    public function __construct(private View $form)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="auth">
    <div class="auth-aside">
        <p class="auth-lead">Dites où en sont vos projets.</p>
        <ol class="route">
            <li class="route-stop tone-intentions"><span class="route-dot" aria-hidden="true"></span><span class="route-name">Une idée</span><span class="route-date">Déclarez une intention et demandez de l'aide.</span></li>
            <li class="route-stop tone-submitted"><span class="route-dot" aria-hidden="true"></span><span class="route-name">Un dossier</span><span class="route-date">Indiquez quand il est préparé, puis envoyé au financeur.</span></li>
            <li class="route-stop tone-accepted"><span class="route-dot" aria-hidden="true"></span><span class="route-name">Une décision</span><span class="route-date">Notez la réponse et ce qu'elle vous a appris.</span></li>
        </ol>
    </div>
    <section class="card form-card"><div class="card-body">{{form}}</div></section>
</div>
HTML, ['form' => $this->form]);
    }
}
