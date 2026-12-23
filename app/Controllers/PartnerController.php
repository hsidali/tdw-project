<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\AnalysisFilters;
use App\Models\Country;
use App\Models\FundingProgram;
use App\Models\Institution;
use App\Models\Partner;
use App\Models\PartnerAnalysis;
use App\Models\Region;
use App\Views\Pages\ErrorView;
use App\Views\Pages\LogoFormView;
use App\Views\Pages\PartnerAnalysisView;
use App\Views\Pages\PartnerFiltersView;
use App\Views\Pages\PartnerRankingView;
use App\Views\Pages\PartnerShowView;

/**
 * The partners: the look-up behind the autocomplete of the project's
 * partners page, the partner analysis (charts, ranking) and the page of one
 * partner. The analysis is national for the ministry and admin roles; a
 * manager only ever gets the collaborations of their own institution.
 */
final class PartnerController extends Controller
{
    /** Ajax: the partners whose name matches ?q=, in ?country_id= when given. Answers a JSON list. */
    public function search(): Response
    {
        $country = $this->request->query('country_id', '');
        return Response::json((new Partner($this->app->db()))->search(
            $this->request->query('q', ''), ctype_digit($country) ? (int) $country : null,
        ));
    }

    public function index(): Response
    {
        $db = $this->app->db();
        $national = $this->ownInstitutionOnly() === null;
        $choices = [
            'country' => ['Pays', (new Country($db))->options()],
            'program' => ['Programme', (new FundingProgram($db))->options()],
        ];
        if ($national) {
            $choices['region'] = ['Région', (new Region($db))->options()];
            $choices['institution'] = ['Établissement', (new Institution($db))->options()];
        }
        return $this->page('Partenaires', new PartnerAnalysisView(
            $national, new PartnerFiltersView($choices, $this->filters()), $this->rankingView(),
        ));
    }

    /** The numbers of the cards. */
    public function figures(): Response
    {
        return Response::json($this->analysis($this->filters())->figures());
    }

    /** The collaborations by continent and by country. */
    public function places(): Response
    {
        $analysis = $this->analysis($this->filters());
        return Response::json(['continents' => $analysis->byContinent(), 'countries' => $analysis->byCountry()]);
    }

    /** The ranking alone, asked by Ajax when a filter or a page changes. */
    public function results(): Response
    {
        return $this->fragment($this->rankingView());
    }

    /** One partner, with every project it takes part in, whatever the filters of the analysis were. */
    public function show(): Response
    {
        $id = $this->request->query('id', '');
        $partner = ctype_digit($id) ? (new Partner($this->app->db()))->details((int) $id) : null;
        if ($partner === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Ce partenaire n\'existe pas.'), 404);
        }
        $analysis = $this->analysis(AnalysisFilters::fromQuery([]));
        return $this->page($partner['name'], new PartnerShowView(
            $partner, $analysis->projectsOf((int) $id, $this->pageNumber()), $analysis->institutionsOf((int) $id),
            $this->ownInstitutionOnly() === null,
            $this->can('admin.panel') ? new LogoFormView(Csrf::token($this->request->session), 'partner', $partner['id'], $partner['logo']) : null,
            $this->can('admin.panel') ? Url::to('merge', 'index', ['kind' => 'partner', 'duplicate' => $partner['id']]) : null,
        ));
    }

    // ---------------------------------------------------------------

    private function filters(): AnalysisFilters
    {
        $filters = AnalysisFilters::fromQuery($this->request->query);
        return $this->ownInstitutionOnly() === null ? $filters : $filters->withoutPlaces();
    }

    private function analysis(AnalysisFilters $filters): PartnerAnalysis
    {
        return new PartnerAnalysis($this->app->db(), $this->ownInstitutionOnly(), $filters);
    }

    private function rankingView(): PartnerRankingView
    {
        $filters = $this->filters();
        return new PartnerRankingView($this->analysis($filters)->ranking($this->pageNumber()), $filters, $this->ownInstitutionOnly() === null);
    }
}
