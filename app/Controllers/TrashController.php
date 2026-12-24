<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Trash;
use App\Views\Pages\ErrorView;
use App\Views\Pages\TrashView;

/** The superadmin's Trash: the logically deleted records of one table (?table=), each with a button that restores it. */
final class TrashController extends Controller
{
    public function index(): Response
    {
        return isset(Trash::titles()[$this->table()]) ? $this->listPage() : $this->notFound();
    }

    /** Refused while the record has nowhere to go back to: the list comes back saying why. */
    public function restore(): Response
    {
        $trash = new Trash($this->app->db());
        $record = $trash->find($this->table(), $this->recordId());
        if ($record === null) {
            return $this->notFound();
        }
        $refusal = $trash->restore($this->table(), $record['id'], $this->auditLog());
        if ($refusal !== null) {
            return $this->listPage('Restauration refusée : « ' . $record['name'] . ' ». ' . $refusal);
        }
        $this->request->session->flash('Élément restauré : ' . $record['name'] . '.');
        return $this->redirect(Url::to('trash', 'index', ['table' => $this->table()]));
    }

    // ---------------------------------------------------------------

    private function table(): string
    {
        return $this->request->query('table', array_key_first(Trash::titles()));
    }

    private function listPage(?string $refusal = null): Response
    {
        $trash = new Trash($this->app->db());
        $view = new TrashView(Csrf::token($this->request->session), $this->table(), $trash->counts(), $trash->list($this->table(), $this->pageNumber()), $refusal);
        return $this->page('Corbeille', $view, $refusal === null ? 200 : 409);
    }

    private function notFound(): Response
    {
        return $this->page('Erreur 404', new ErrorView(404, 'Cet élément n\'est pas dans la corbeille.'), 404);
    }
}
