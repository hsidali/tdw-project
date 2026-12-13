<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Partner;

/** The partner look-up behind the autocomplete of the project's partners page. */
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
}
