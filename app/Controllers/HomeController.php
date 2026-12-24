<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Url;
use App\Models\Call;
use App\Models\FundingProgram;
use App\Models\Institution;
use App\Models\Setting;
use App\Views\Pages\HomeView;
use App\Views\Pages\HowItWorksView;

final class HomeController extends Controller
{
    /** How many open calls the home page shows as cards (the others are one click away). */
    private const CALLS_SHOWN = 6;

    public function index(): Response
    {
        if ($this->can('dashboard.home')) {
            return $this->redirect(Url::to('dashboard'));
        }
        $settings = new Setting($this->app->db());
        $now = $this->app->clock()->now();
        $calls = (new Call($this->app->db()))->openOn($now);
        $view = new HomeView(
            $settings->siteName(), $settings->get('home_intro'), $this->request->account() !== null,
            array_slice($calls, 0, self::CALLS_SHOWN), count($calls), $now,
            (new FundingProgram($this->app->db()))->listActive(),
            (new Institution($this->app->db()))->selectable(),
        );
        return $this->page('Accueil', $view);
    }

    /** Public page: what an intention, a project, a declaration and a help request are. */
    public function how(): Response
    {
        return $this->page('Comment ça marche', new HowItWorksView($this->request->account() !== null));
    }
}
