<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Call;
use App\Models\Setting;
use App\Views\Pages\OpenCallsView;

final class CallController extends Controller
{
    /** Public page: the calls still open today, by the application's clock. */
    public function open(): Response
    {
        $now = $this->app->clock()->now();
        $calls = (new Call($this->app->db()))->openOn($now);
        $intro = (new Setting($this->app->db()))->get('open_calls_intro');
        return $this->page('Appels ouverts', new OpenCallsView($intro, $calls, $now));
    }
}
