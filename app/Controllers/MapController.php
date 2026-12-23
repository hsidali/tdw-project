<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Url;
use App\Models\CollaborationMap;
use App\Models\Country;
use App\Models\Partner;
use App\Views\Pages\MapView;

/** The world map of collaborations: the page, and the JSON that assets/js/map.js asks for. */
final class MapController extends Controller
{
    public function index(): Response
    {
        return $this->page('Carte', new MapView());
    }

    /** The bubbles: partners and projects by continent and by country, with the Algerian partners when ?algeria=1. */
    public function places(): Response
    {
        $map = new CollaborationMap($this->app->db());
        $withAlgeria = $this->request->query('algeria') === '1';
        return Response::json(['continents' => $map->continents($withAlgeria), 'countries' => $map->countries($withAlgeria)]);
    }

    /** The pop-up of a country. */
    public function country(): Response
    {
        $id = $this->askedId();
        $country = $id === null ? null : (new Country($this->app->db()))->find($id);
        return $country === null ? $this->notFound() : $this->popup($country['name'], (new CollaborationMap($this->app->db()))->ofCountry($id));
    }

    /** The pop-up of a partner that has its own marker. */
    public function partner(): Response
    {
        $id = $this->askedId();
        $partner = $id === null ? null : (new Partner($this->app->db()))->find($id);
        return $partner === null ? $this->notFound() : $this->popup($partner['name'], (new CollaborationMap($this->app->db()))->ofPartner($id));
    }

    // ---------------------------------------------------------------

    private function askedId(): ?int
    {
        $id = $this->request->query('id', '');
        return ctype_digit($id) ? (int) $id : null;
    }

    private function notFound(): Response
    {
        return Response::json(['error' => 'Introuvable.'], 404);
    }

    /** What a pop-up says, each partner and project with the address of its page. */
    private function popup(string $name, array $found): Response
    {
        foreach (['partners' => 'partner', 'projects' => 'project'] as $list => $controller) {
            $found[$list] = array_map(fn(array $row) => $row + ['url' => Url::to($controller, 'show', ['id' => $row['id']])], $found[$list]);
        }
        return Response::json(['name' => $name] + $found);
    }
}
