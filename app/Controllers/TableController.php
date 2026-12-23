<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\FundingProgram;
use App\Models\Institution;
use App\Models\ProjectFilters;
use App\Models\ProjectTable;
use App\Models\ProjectType;
use App\Models\Region;
use App\Views\Pages\ProjectTableFiltersView;
use App\Views\Pages\ProjectTableResultsView;
use App\Views\Pages\ProjectTableView;

/**
 * The table of projects: national for the ministry and admin roles, limited
 * to their institution for a manager.
 */
final class TableController extends Controller
{
    public function index(): Response
    {
        $filters = $this->filters();
        $institutionId = $this->scope();
        $db = $this->app->db();
        $choices = [
            'type' => ['Type', (new ProjectType($db))->options()],
            'scope' => ['Portée', ProjectFilters::SCOPES],
            'state' => ['État', ProjectFilters::STATES],
            'decision' => ['Décision', ProjectFilters::DECISIONS],
            'program' => ['Programme', (new FundingProgram($db))->options()],
        ];
        if ($institutionId === null) {
            $choices['region'] = ['Région', (new Region($db))->options()];
            $choices['institution'] = ['Établissement', (new Institution($db))->options()];
        }
        return $this->page('Tableau des projets', new ProjectTableView(
            $institutionId === null,
            new ProjectTableFiltersView($choices, $filters),
            $this->table($institutionId, $filters),
        ));
    }

    /** The results alone, asked by Ajax when a filter or a page changes. */
    public function results(): Response
    {
        return $this->fragment($this->table($this->scope(), $this->filters()));
    }

    /** The institution the table is limited to, from the account and never from the request; null for the whole country. */
    private function scope(): ?int
    {
        return $this->can('table.national') ? null : (int) $this->request->account()['institution_id'];
    }

    private function filters(): ProjectFilters
    {
        $filters = ProjectFilters::fromQuery($this->request->query);
        return $this->scope() === null ? $filters : $filters->withoutPlaces();
    }

    private function table(?int $institutionId, ProjectFilters $filters): ProjectTableResultsView
    {
        $page = $this->request->query('page', '');
        return new ProjectTableResultsView(
            (new ProjectTable($this->app->db()))->search($institutionId, $filters, $this->app->clock()->now(), ctype_digit($page) ? (int) $page : 1),
            $filters,
            $institutionId === null,
        );
    }
}
