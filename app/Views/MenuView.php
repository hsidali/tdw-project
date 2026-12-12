<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\AccessPolicy;
use App\Core\Url;
use App\Core\View;
use App\Models\Account;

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
        ['Administration', 'admin', 'index', 'admin.panel'],
        ['Mon profil', 'profile', 'edit', 'logged_in'],
    ];

    public function __construct(
        private ?array $account,
        private AccessPolicy $policy,
        private string $csrfToken,
    ) {
    }

    public function render(): string
    {
        $links = [];
        foreach (self::ENTRIES as [$label, $controller, $action, $ability]) {
            if ($this->policy->allows($this->account, $ability)) {
                $links[] = new LinkView(Url::to($controller, $action), $label);
            }
        }

        if ($this->account === null) {
            return $this->fill('{{links}} {{login}}', [
                'links' => $links,
                'login' => new LinkView(Url::to('auth', 'login'), 'Connexion'),
            ]);
        }
        return $this->fill(<<<'HTML'
{{links}}
<span class="who">{{username}} · {{role}}</span>
<form method="post" action="{{logout}}" class="inline">
    {{csrf}}
    <button type="submit">Déconnexion</button>
</form>
HTML, [
            'links'    => $links,
            'username' => $this->account['username'],
            'role'     => Account::roleLabel($this->account['role']),
            'logout'   => Url::to('auth', 'logout'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
        ]);
    }
}
