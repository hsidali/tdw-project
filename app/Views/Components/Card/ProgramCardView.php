<?php
declare(strict_types=1);

namespace App\Views\Components\Card;

use App\Core\View;
use App\Views\Components\Ui\ScopeTagView;

/** One funding program, a line of the directory: acronym, scope, name, funder and a link to its own site. */
final class ProgramCardView extends View
{
    /** @param array<string, mixed> $program one row of FundingProgram::listActive() */
    public function __construct(private array $program)
    {
    }

    public function render(): string
    {
        $p = $this->program;
        $scope = match ($p['scope_hint']) {
            'international' => 'International',
            'national'      => 'National',
            default         => '',
        };
        $link = '<a class="program-link" href="{{website}}" target="_blank" rel="noopener noreferrer">Site du programme<span class="visually-hidden"> (s\'ouvre dans un nouvel onglet)</span></a>';
        $template = <<<'HTML'
<li class="program-row">
    <span class="program-acronym">{{acronym}}</span>
    <div>
        <h3>{{name}}</h3>
        <p class="program-funder">{{funder}}</p>
    </div>
    <div class="program-side">{{scope}}
HTML . ((string) $p['website'] !== '' ? $link : '') . "</div>\n</li>";

        return $this->fill($template, [
            'acronym' => $p['acronym'] !== '' ? $p['acronym'] : $p['name'],
            'scope'   => $scope === '' ? [] : new ScopeTagView($scope),
            'name'    => $p['name'],
            'funder'  => $p['funder'] !== '' ? $p['funder'] : 'Financeur non précisé',
            'website' => (string) $p['website'],
        ]);
    }
}
