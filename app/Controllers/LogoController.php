<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\FileStorage;
use App\Core\Response;
use App\Core\Url;
use App\Models\Logo;
use App\Views\Components\Card\NarrowCardView;
use App\Views\Pages\ErrorView;
use App\Views\Pages\LogoFormView;

/** The logos: ?kind= is institution or partner, ?id= is which one. */
final class LogoController extends Controller
{
    /** Sends the image. An institution's logo is public; a partner's follows the page of the partner. */
    public function show(): Response
    {
        if ($this->kind() === 'partner' && !$this->can('partner.view')) {
            return $this->forbidden();
        }
        $path = (new Logo($this->app->db()))->path($this->kind(), $this->recordId(), $this->storage());
        if ($path === null) {
            return $this->notFound();
        }
        return new Response(200, ['Content-Type' => (string) FileStorage::mimeType($path)], (string) file_get_contents($path));
    }

    /** Replaces the logo with the file of the form's `logo` field. */
    public function upload(): Response
    {
        $logos = new Logo($this->app->db());
        if (!$logos->hasOwner($this->kind(), $this->recordId())) {
            return $this->notFound();
        }
        $back = $this->kind() === 'partner'
            ? Url::to('partner', 'show', ['id' => $this->recordId()])
            : Url::to('reference', 'edit', ['table' => 'institution', 'id' => $this->recordId()]);
        $file = $this->request->files['logo'] ?? [];
        $error = $logos->replace($this->kind(), $this->recordId(), is_array($file) ? $file : [], $this->storage(), $this->auditLog());
        if ($error !== null) {
            $form = new LogoFormView(Csrf::token($this->request->session), $this->kind(), $this->recordId(), null, $error, $back);
            return $this->page('Logo', new NarrowCardView($form), 422);
        }
        $this->request->session->flash('Logo enregistré.');
        return $this->redirect($back);
    }

    private function storage(): FileStorage
    {
        return new FileStorage($this->app->uploadDir());
    }

    private function kind(): string
    {
        return $this->request->query('kind', '');
    }

    private function notFound(): Response
    {
        return $this->page('Erreur 404', new ErrorView(404, 'Ce logo n\'existe pas.'), 404);
    }
}
