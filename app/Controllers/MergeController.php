<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Call;
use App\Models\Mergeable;
use App\Models\Partner;
use App\Views\Pages\ErrorView;
use App\Views\Pages\MergeView;

/** The merge of two duplicates; ?kind= says of what. The work is in the models (see Mergeable). */
final class MergeController extends Controller
{
    private const MODELS = ['call' => Call::class, 'partner' => Partner::class];

    /** GET: the choice of the two records, one already chosen with ?duplicate=. POST: merges them. */
    public function index(): Response
    {
        $kind = $this->request->query('kind', 'call');
        $class = self::MODELS[$kind] ?? null;
        if ($class === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Cette page n\'existe pas.'), 404);
        }
        $model = new $class($this->app->db());
        if ($this->request->method === 'GET') {
            return $this->form($kind, $model, '', $this->request->query('duplicate', ''), null);
        }

        $keep = $this->request->input('keep', '');
        $duplicate = $this->request->input('duplicate', '');
        $refusal = $model->merge(
            ctype_digit($keep) ? (int) $keep : 0, ctype_digit($duplicate) ? (int) $duplicate : 0,
            $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog(),
        );
        if ($refusal !== null) {
            return $this->form($kind, $model, $keep, $duplicate, $refusal);
        }
        $this->request->session->flash('Fusion faite : le doublon est supprimé, ses projets sont rattachés à l\'élément gardé.');
        return $this->redirect(Url::to('merge', 'index', ['kind' => $kind]));
    }

    private function form(string $kind, Mergeable $model, string $keep, string $duplicate, ?string $refusal): Response
    {
        $view = new MergeView(Csrf::token($this->request->session), $kind, $model->mergeChoices(), $keep, $duplicate, $refusal);
        return $this->page('Fusion des doublons', $view, $refusal === null ? 200 : 422);
    }
}
