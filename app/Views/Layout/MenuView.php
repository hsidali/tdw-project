<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\AccessPolicy;
use App\Core\Url;
use App\Core\View;

/**
 * The pages an account can go to. Each entry names the ability its page
 * needs, and is shown only when the access policy grants it, so the menu
 * follows the role without comparing roles. $grouped puts them in titled
 * groups (the sidebar), without the groups the account has no page in;
 * otherwise they follow each other in the order of BAR (the bar).
 */
final class MenuView extends View
{
    /** group => entries: label, controller, action, ability */
    private const ENTRIES = [
        'Général' => [
            ['Accueil', 'home', 'index', 'public'],
            ['Appels ouverts', 'call', 'open', 'public'],
            ['Comment ça marche', 'home', 'how', 'public'],
        ],
        'Mes dossiers' => [
            ['Mes intentions', 'intention', 'index', 'intention.declare'],
            ['Mes projets', 'project', 'index', 'project.declare'],
        ],
        'Suivi' => [
            ['Tableau des projets', 'table', 'index', 'table.view'],
            ['À relancer', 'manager', 'followup', 'institution.manage'],
            ['Demandes d\'aide', 'help', 'index', 'institution.manage'],
        ],
        'Analyse' => [
            ['Tableau de bord', 'dashboard', 'index', 'dashboard.view'],
            ['Analyse des échecs', 'analysis', 'index', 'analysis.view'],
            ['Partenaires', 'partner', 'index', 'partner.view'],
            ['Carte', 'map', 'index', 'map.view'],
        ],
        'Gestion' => [
            ['Comptes à valider', 'manager', 'accounts', 'institution.manage'],
            ['Créer un appel', 'call', 'new', 'call.create'],
            ['Mon établissement', 'manager', 'settings', 'institution.manage'],
            ['Comptes', 'account', 'index', 'admin.panel'],
            ['Données de référence', 'reference', 'index', 'admin.panel'],
            ['Fusion des doublons', 'merge', 'index', 'admin.panel'],
            ['Saisies « Autre »', 'other', 'index', 'admin.panel'],
            ['Administration', 'admin', 'index', 'admin.panel'],
        ],
        'Superadministration' => [
            ['Journal d\'audit', 'audit', 'index', 'audit.read'],
            ['Corbeille', 'trash', 'index', 'trash.restore'],
        ],
    ];

    /** The entries of the bar, in order: the account's own pages, then the public ones. */
    private const BAR = [
        'home/index', 'dashboard/index', 'table/index', 'analysis/index', 'partner/index', 'map/index',
        'intention/index', 'project/index', 'call/open', 'home/how',
    ];

    /** @param string $currentRoute "controller/action" of the page being shown */
    public function __construct(private ?array $account, private string $currentRoute, private AccessPolicy $policy, private bool $grouped)
    {
    }

    public function render(): string
    {
        $groups = [];
        foreach (self::ENTRIES as $title => $entries) {
            foreach ($entries as [$label, $controller, $action, $ability]) {
                // Where the dashboard is the home page, the pages that present the platform are left to the footer.
                $presentation = $controller === 'home' && $this->policy->allows($this->account, 'dashboard.home');
                if ($this->policy->allows($this->account, $ability) && !$presentation) {
                    $groups[$title]["$controller/$action"] = new NavLinkView(Url::to($controller, $action), $label, $this->current($controller, $action));
                }
            }
        }
        if (!$this->grouped) {
            // In the order of BAR; an entry missing from it would come last.
            $links = array_merge(...array_values($groups));
            $order = array_intersect_key(array_flip(self::BAR), $links);
            return $this->fill('{{links}}', ['links' => array_replace($order, $links)]);
        }
        $views = [];
        foreach ($groups as $title => $links) {
            $views[] = new MenuGroupView('menu-' . (count($views) + 1), $title, $links);
        }
        return $this->fill('{{groups}}', ['groups' => $views]);
    }

    /**
     * How an entry is marked (see NavLinkView). A page without an entry of
     * its own, such as one project, belongs to its controller's section.
     */
    private function current(string $controller, string $action): ?string
    {
        if ("$controller/$action" === $this->currentRoute) {
            return 'page';
        }
        $routes = array_map(fn(array $entry) => "$entry[1]/$entry[2]", array_merge(...array_values(self::ENTRIES)));
        return $action === 'index' && !in_array($this->currentRoute, $routes, true)
            && str_starts_with($this->currentRoute, "$controller/") ? 'true' : null;
    }
}
