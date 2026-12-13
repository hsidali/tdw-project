<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Setting;
use App\Views\Pages\AdminHomeView;

final class AdminController extends Controller
{
    /** Administration home: for now, the platform settings (read-only). */
    public function index(): Response
    {
        $settings = (new Setting($this->app->db()))->all();
        return $this->page('Administration', new AdminHomeView($settings));
    }
}
