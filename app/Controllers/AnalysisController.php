<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\View;
use App\Models\AnalysisFilters;
use App\Models\FailureAnalysis;
use App\Models\FeedbackAnalysis;
use App\Models\FundingProgram;
use App\Models\HelpNeedAnalysis;
use App\Models\Institution;
use App\Models\Region;
use App\Views\Pages\AnalysisChartsView;
use App\Views\Pages\AnalysisFiltersView;
use App\Views\Pages\AnalysisView;
use App\Views\Pages\FeedbackResultsView;
use App\Views\Pages\HelpNeedResultsView;

/**
 * The failure and help-need analysis: a page of charts with the JSON its
 * script draws them from, the list of help requests (read-only, ability
 * 'help.read') and the list of evaluator feedback, all with the same
 * filters. National for the ministry and admin roles; a manager only ever
 * gets their own institution.
 */
final class AnalysisController extends Controller
{
    public function index(): Response
    {
        return $this->analysisPage('index', new AnalysisChartsView($this->ownInstitutionOnly() === null));
    }

    /** The number of cases and the ranked causes of each context. */
    public function causes(): Response
    {
        $analysis = $this->failures();
        return Response::json(['cases' => $analysis->cases(), 'rankings' => $analysis->rankings()]);
    }

    /** The causes by program and by institution. */
    public function comparisons(): Response
    {
        $analysis = $this->failures();
        return Response::json([
            'causes' => $analysis->causes(),
            'programs' => $analysis->byProgram(),
            'institutions' => $analysis->byInstitution(),
        ]);
    }

    public function needs(): Response
    {
        return Response::json(['needs' => $this->helpNeeds()->needs()]);
    }

    public function help(): Response
    {
        return $this->analysisPage('help', $this->helpList());
    }

    /** The help requests alone, asked by Ajax when a filter or a page changes. */
    public function helpResults(): Response
    {
        return $this->fragment($this->helpList());
    }

    public function feedback(): Response
    {
        return $this->analysisPage('feedback', $this->feedbackList());
    }

    /** The feedback alone, like helpResults(). */
    public function feedbackResults(): Response
    {
        return $this->fragment($this->feedbackList());
    }

    // ---------------------------------------------------------------

    /** The tabs and the filters around the content of one tab, named by its action. */
    private function analysisPage(string $action, View $content): Response
    {
        $db = $this->app->db();
        $national = $this->ownInstitutionOnly() === null;
        $choices = ['program' => ['Programme', (new FundingProgram($db))->options()]];
        if ($national) {
            $choices['region'] = ['Région', (new Region($db))->options()];
            $choices['institution'] = ['Établissement', (new Institution($db))->options()];
        }
        $filters = $this->filters();
        return $this->page('Analyse des échecs', new AnalysisView(
            $action, $national, $this->can('help.read'), $filters, new AnalysisFiltersView($action, $choices, $filters), $content,
        ));
    }

    private function filters(): AnalysisFilters
    {
        $filters = AnalysisFilters::fromQuery($this->request->query);
        return $this->ownInstitutionOnly() === null ? $filters : $filters->withoutPlaces();
    }

    private function failures(): FailureAnalysis
    {
        return new FailureAnalysis($this->app->db(), $this->ownInstitutionOnly(), $this->filters());
    }

    private function helpNeeds(): HelpNeedAnalysis
    {
        return new HelpNeedAnalysis($this->app->db(), $this->ownInstitutionOnly(), $this->filters());
    }

    private function helpList(): HelpNeedResultsView
    {
        return new HelpNeedResultsView($this->helpNeeds()->requests($this->pageNumber()), $this->filters());
    }

    private function feedbackList(): FeedbackResultsView
    {
        $feedback = new FeedbackAnalysis($this->app->db(), $this->ownInstitutionOnly(), $this->filters());
        return new FeedbackResultsView($feedback->feedback($this->pageNumber()), $this->filters(), $this->ownInstitutionOnly() === null);
    }
}
