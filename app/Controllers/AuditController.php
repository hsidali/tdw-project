<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\AuditFilters;
use App\Models\AuditTable;
use App\Views\Pages\AuditResultsView;
use App\Views\Pages\AuditView;

/** The superadmin reads the audit log. Nothing here writes: the log is append-only. */
final class AuditController extends Controller
{
    public function index(): Response
    {
        return $this->page('Journal d\'audit', new AuditView($this->filters(), $this->resultsView()));
    }

    /** The entries alone, asked by Ajax when a filter or a page changes. */
    public function results(): Response
    {
        return $this->fragment($this->resultsView());
    }

    // ---------------------------------------------------------------

    private function filters(): AuditFilters
    {
        return AuditFilters::fromQuery($this->request->query);
    }

    private function resultsView(): AuditResultsView
    {
        return new AuditResultsView((new AuditTable($this->app->db()))->search($this->filters(), $this->pageNumber()), $this->filters());
    }
}
