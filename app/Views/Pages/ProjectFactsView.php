<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Views\Components\Ui\ElementView;

/** The facts of a project: classification, program and call, institution and region, holder, dates and budget estimate. */
final class ProjectFactsView extends View
{
    private const SCOPES = ['national' => 'National', 'international' => 'International'];

    /** @param array<string, mixed> $project a row of Project::details() */
    public function __construct(private array $project)
    {
    }

    public function render(): string
    {
        $p = $this->project;
        $program = $p['program_name'] === null ? null : $p['program_name'] . ($p['program_acronym'] === '' ? '' : ' (' . $p['program_acronym'] . ')');
        $call = $p['call_title'] !== null ? $p['call_title'] . ' (' . $p['call_year'] . ')' : $p['other_call_name'];
        $dates = [
            ...($p['start_date'] === null ? [] : ['du ', new DateView($p['start_date']), ' ']),
            ...($p['end_date'] === null ? [] : ['au ', new DateView($p['end_date'])]),
        ];
        $facts = [
            'Type' => $p['type_label'],
            'Portée' => self::SCOPES[$p['scope']],
            'Programme' => $program,
            'Appel' => $call,
            'Établissement' => $p['institution_name'],
            'Région' => $p['region_name'],
            'Porteur' => $p['holder_name'],
            'Dates du projet' => $dates === [] ? null : $dates,
            'Déclaré soumis le' => $p['submitted_at'] === null ? null : new DateView($p['submitted_at']),
            'Budget estimé' => $p['estimated_budget'] === null ? null : number_format((float) $p['estimated_budget'], 2, ',', ' ') . ' ' . $p['currency'],
            'Résumé' => $p['summary'],
            'Équipe' => $p['team_note'],
        ];
        $rows = [];
        foreach ($facts as $label => $value) {
            $rows[] = [new ElementView('dt', $label, 'col-sm-3'), new ElementView('dd', $value ?? '—', 'col-sm-9')];
        }
        return $this->fill('<dl class="row">{{rows}}</dl>', ['rows' => $rows]);
    }
}
