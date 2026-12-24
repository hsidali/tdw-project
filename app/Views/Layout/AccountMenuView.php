<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\Url;
use App\Core\View;
use App\Models\Account;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\CsrfFieldView;

/** Who is logged in, at the end of the bar or at the bottom of the sidebar: opens on the profile and the logout. The theme button sits beside it. */
final class AccountMenuView extends View
{
    public function __construct(private array $account, private string $currentRoute, private string $csrfToken, private bool $inBar)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="{{class}}">
    <button class="btn account-button dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Mon compte : {{username}} · {{role}}">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.2-3.6 4.2-5.4 8-5.4s6.8 1.8 8 5.4"/></g></svg>
        <span class="account-who"><span class="d-block text-truncate">{{username}}</span><span class="d-block text-truncate account-role">{{role}}</span></span>
    </button>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="{{profile}}"{{current}}>Mon profil</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
            <form method="post" action="{{logout}}" class="m-0">
                {{csrf}}
                <button type="submit" class="dropdown-item">Déconnexion</button>
            </form>
        </li>
    </ul>
    {{theme}}
</div>
HTML, [
            'username' => $this->account['username'],
            'role'     => Account::roleLabel($this->account['role']),
            'profile'  => Url::to('profile', 'edit'),
            'current'  => $this->currentRoute === 'profile/edit' ? new AttributeView('aria-current', 'page') : [],
            'logout'   => Url::to('auth', 'logout'),
            'class'    => $this->inBar ? 'bar-tools dropdown' : 'sidebar-account dropup',
            'theme'    => new ThemeButtonView(),
            'csrf'     => new CsrfFieldView($this->csrfToken),
        ]);
    }
}
