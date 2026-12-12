<?php
declare(strict_types=1);

namespace App\Views;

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
<section class="error">
    <h1>Erreur {{status}}</h1>
    <p>{{message}}</p>
    <p><a href="index.php">Retour à l'accueil</a></p>
</section>
HTML, ['status' => $this->status, 'message' => $this->message]);
    }
}
