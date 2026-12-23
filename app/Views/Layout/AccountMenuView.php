<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\Url;
use App\Core\View;
use App\Models\Account;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\CsrfFieldView;

/** Who is logged in, at the right of the bar: opens on the profile and the logout. On a phone only the icon shows. */
final class AccountMenuView extends View
{
    public function __construct(private array $account, private string $currentRoute, private string $csrfToken)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="dropdown ms-auto" data-bs-theme="light">
    <button class="btn account-button dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mon compte : {{who}}">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.2-3.6 4.2-5.4 8-5.4s6.8 1.8 8 5.4"/></g></svg>
        <span class="d-none d-md-inline">{{who}}</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li class="d-md-none"><p class="dropdown-header mb-0">{{who}}</p></li>
        <li><a class="dropdown-item" href="{{profile}}"{{current}}>Mon profil</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
            <form method="post" action="{{logout}}" class="m-0">
                {{csrf}}
                <button type="submit" class="dropdown-item">Déconnexion</button>
            </form>
        </li>
    </ul>
</div>
HTML, [
            'who'     => $this->account['username'] . ' · ' . Account::roleLabel($this->account['role']),
            'profile' => Url::to('profile', 'edit'),
            'current' => $this->currentRoute === 'profile/edit' ? new AttributeView('aria-current', 'page') : [],
            'logout'  => Url::to('auth', 'logout'),
            'csrf'    => new CsrfFieldView($this->csrfToken),
        ]);
    }
}
