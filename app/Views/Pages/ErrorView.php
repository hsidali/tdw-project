<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** Error pages: 403, 404, 405, 500. */
final class ErrorView extends View
{
    public function __construct(
        private int $status,
        private string $message,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<section class="error-page">
    <p class="error-code" aria-hidden="true">{{status}}</p>
    <h1>Erreur {{status}}</h1>
    <p class="lead-text">{{message}}</p>
    <a class="btn btn-primary" href="index.php">Retour à l'accueil</a>
</section>
HTML, ['status' => $this->status, 'message' => $this->message]);
    }
}
