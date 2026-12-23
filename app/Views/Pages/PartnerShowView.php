<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Country;
use App\Models\Partner;
use App\Models\ProjectPartner;
use App\Views\Components\Table\DataTableView;
use App\Views\Components\Table\PagedTableView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;
use App\Views\Components\Ui\LogoView;
use App\Views\Components\Ui\PageHeaderView;
use App\Views\Components\Ui\StatusPillView;
use DateTimeImmutable;

/**
 * The page of a partner: its details, the Algerian institutions it works with
 * and its projects. A manager sees their own institution's projects only.
 */
final class PartnerShowView extends View
{
    /**
     * @param array<string, mixed> $partner a row of Partner::details()
     * @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $projects from PartnerAnalysis::projectsOf()
     * @param array<int, array{label: string, total: int, submitted: int, accepted: int}> $institutions from PartnerAnalysis::institutionsOf()
     * @param LogoFormView|null $logoForm the form that changes the logo, for those who may; the others only see the logo
     * @param string|null $mergeUrl the page that merges this partner into another, for those who may
     */
    public function __construct(private array $partner, private array $projects, private array $institutions, private bool $national, private ?LogoFormView $logoForm, private ?string $mergeUrl)
    {
    }

    public function render(): string
    {
        $p = $this->partner;
        $facts = [];
        foreach ([
            'Type' => Partner::TYPES[$p['type']],
            'Pays' => $p['country'] . ' (' . Country::CONTINENTS[$p['continent']] . ')',
            'Ville' => $p['city'],
            'Site web' => (string) $p['website'] === '' ? '—' : new LinkView($p['website'], $p['website']),
        ] as $label => $value) {
            $facts[] = [new ElementView('dt', $label, 'col-sm-3'), new ElementView('dd', $value, 'col-sm-9')];
        }
        $institutions = new DataTableView([
            'Établissement' => fn(array $r) => $r['label'],
            'Projets' => fn(array $r) => (string) $r['total'],
            'Soumis' => fn(array $r) => (string) $r['submitted'],
            'Acceptés' => fn(array $r) => (string) $r['accepted'],
        ], $this->institutions, 'Établissements algériens impliqués', 'Aucun établissement pour le moment.');

        return $this->fill(<<<'HTML'
{{header}}
{{logo}}
<dl class="row">{{facts}}</dl>
<h2 class="h5 mt-4">Établissements algériens impliqués</h2>
{{institutions}}
<h2 class="h5 mt-4">Projets</h2>
{{projects}}
{{logoForm}}
{{merge}}
<p class="mt-4">{{back}}</p>
HTML, [
            'header' => new PageHeaderView($p['name'], $this->national ? null : 'Les projets de votre établissement avec ce partenaire.'),
            'logo' => new LogoView('partner', $p['id'], $p['logo']),
            'logoForm' => $this->logoForm ?? [],
            'merge' => $this->mergeUrl === null ? [] : new ButtonLinkView($this->mergeUrl, 'Fusionner ce partenaire avec un autre', 'btn btn-outline-secondary'),
            'facts' => $facts,
            'institutions' => $institutions,
            'projects' => $this->projects(),
            'back' => new LinkView(Url::to('partner', 'index'), 'Tous les partenaires'),
        ]);
    }

    private function projects(): View
    {
        $date = fn(?string $day): string|View => $day === null ? '—' : new ElementView('span', (new DateTimeImmutable($day))->format('d/m/Y'), 'text-nowrap');
        return new PagedTableView(
            [
                'Projet' => fn(array $r) => new LinkView(Url::to('project', 'show', ['id' => $r['id']]), $r['title']),
                'Établissement' => fn(array $r) => $r['institution'],
                'Programme' => fn(array $r) => $r['program'] ?? '—',
                'Rôle du partenaire' => fn(array $r) => ProjectPartner::ROLES[$r['role']],
                'État' => fn(array $r) => [new StatusPillView($r['status']), $r['archived_at'] === null ? [] : [' ', new StatusPillView('archived')]],
                'Créé le' => fn(array $r) => $date($r['created_at']),
                'Soumis le' => fn(array $r) => $date($r['submitted_at']),
            ],
            $this->projects, ['projet', 'projets'], 'Projets avec ce partenaire', 'Aucun projet avec ce partenaire.',
            fn(int $page) => Url::to('partner', 'show', ['id' => $this->partner['id'], 'page' => $page]),
        );
    }
}
