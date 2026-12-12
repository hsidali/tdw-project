<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Setting;
use App\Views\HomeView;

final class HomeController extends Controller
{
    public function index(): Response
    {
        $settings = new Setting($this->app->db());
        $view = new HomeView($settings->siteName(), $settings->get('home_intro'), $this->request->account() !== null);
        return $this->page('Accueil', $view);
    }
}
