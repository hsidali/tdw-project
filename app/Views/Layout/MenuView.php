<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\AccessPolicy;
use App\Core\Url;
use App\Core\View;
use App\Models\Account;
use App\Views\Components\Form\CsrfFieldView;

/**
 * The menu of the layout. Each entry names the ability its page needs, and
 * the entry is shown only when the access policy grants it to the
 * logged-in account, so the menu follows the role without comparing roles.
 * Later tickets add their pages here, with their ability.
 */
final class MenuView extends View
{
    /** label, controller, action, ability */
    private const ENTRIES = [
        ['Accueil', 'home', 'index', 'public'],
        ['Appels ouverts', 'call', 'open', 'public'],
        ['Mes intentions', 'intention', 'index', 'intention.declare'],
        ['Mes projets', 'project', 'index', 'project.declare'],
        ['Comptes à valider', 'manager', 'accounts', 'institution.manage'],
        ['À relancer', 'manager', 'followup', 'institution.manage'],
        ['Demandes d\'aide', 'help', 'index', 'institution.manage'],
        ['Tableau des projets', 'table', 'index', 'table.view'],
        ['Tableau de bord', 'dashboard', 'index', 'dashboard.view'],
        ['Analyse des échecs', 'analysis', 'index', 'analysis.view'],
        ['Créer un appel', 'call', 'new', 'call.create'],
        ['Mon établissement', 'manager', 'settings', 'institution.manage'],
        ['Administration', 'admin', 'index', 'admin.panel'],
        ['Mon profil', 'profile', 'edit', 'logged_in'],
    ];

    /** @param string $currentRoute "controller/action" of the page being shown */
    public function __construct(
        private ?array $account,
        private string $currentRoute,
        private AccessPolicy $policy,
        private string $csrfToken,
    ) {
    }

    public function render(): string
    {
        $links = [];
        foreach (self::ENTRIES as [$label, $controller, $action, $ability]) {
            if ($this->policy->allows($this->account, $ability)) {
                $links[] = new NavLinkView(Url::to($controller, $action), $label, "$controller/$action" === $this->currentRoute);
            }
        }

        if ($this->account === null) {
            return $this->fill(<<<'HTML'
<ul class="navbar-nav me-auto">{{links}}</ul>
<div class="d-flex flex-wrap gap-2 my-2 my-xl-0">
    <a class="btn btn-outline-light btn-sm" href="{{signup}}">Inscription</a>
    <a class="btn btn-light btn-sm" href="{{login}}">Connexion</a>
</div>
HTML, ['links' => $links, 'login' => Url::to('auth', 'login'), 'signup' => Url::to('auth', 'signup')]);
        }
        return $this->fill(<<<'HTML'
<ul class="navbar-nav me-auto">{{links}}</ul>
<div class="d-flex flex-wrap align-items-center gap-3 my-2 my-xl-0">
    <span class="navbar-text who">{{username}} · {{role}}</span>
    <form method="post" action="{{logout}}" class="m-0">
        {{csrf}}
        <button type="submit" class="btn btn-outline-light btn-sm">Déconnexion</button>
    </form>
</div>
HTML, [
            'links'    => $links,
            'username' => $this->account['username'],
            'role'     => Account::roleLabel($this->account['role']),
            'logout'   => Url::to('auth', 'logout'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
        ]);
    }
}
