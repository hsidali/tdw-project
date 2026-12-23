<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Dashboard;
use App\Models\Institution;
use App\Views\Pages\DashboardView;

/**
 * The dashboard: a page of empty charts, and the JSON its script draws them
 * from. National for the ministry and admin roles, who may choose one
 * institution; a manager only ever gets their own.
 */
final class DashboardController extends Controller
{
    public function index(): Response
    {
        $own = $this->ownInstitutionOnly();
        $years = array_reverse(array_column($this->dashboard()->byYear($this->currentYear()), 'label'));
        return $this->page('Tableau de bord', new DashboardView(
            $own === null ? $this->institutions() : null,
            $this->institution(),
            array_combine($years, $years),
            $this->year(),
        ));
    }

    /** The cards, the states and the funnel. */
    public function figures(): Response
    {
        return Response::json($this->dashboard()->figures());
    }

    public function breakdowns(): Response
    {
        $dashboard = $this->dashboard();
        return Response::json([
            'programs' => $dashboard->byProgram(),
            'institutions' => $dashboard->byInstitution(),
            'regions' => $dashboard->byRegion(),
            'years' => $dashboard->byYear($this->currentYear()),
        ]);
    }

    public function partners(): Response
    {
        $dashboard = $this->dashboard();
        return Response::json(['regions' => $dashboard->partnersByRegion(), 'countries' => $dashboard->partnersByCountry()]);
    }

    private function dashboard(): Dashboard
    {
        return new Dashboard($this->app->db(), $this->institution(), $this->year());
    }

    /** The institution looked at: the manager's own, or the one chosen; null for the whole country. */
    private function institution(): ?int
    {
        $own = $this->ownInstitutionOnly();
        if ($own !== null) {
            return $own;
        }
        $chosen = $this->request->query('institution', '');
        return ctype_digit($chosen) && isset($this->institutions()[(int) $chosen]) ? (int) $chosen : null;
    }

    /** @return array<int, string> */
    private function institutions(): array
    {
        return (new Institution($this->app->db()))->options();
    }

    private function year(): ?int
    {
        $year = $this->request->query('year', '');
        return preg_match('/^\d{4}$/D', $year) === 1 ? (int) $year : null;
    }

    private function currentYear(): int
    {
        return (int) $this->app->clock()->now()->format('Y');
    }
}
