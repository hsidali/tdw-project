<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/**
 * A message box: 'error' for a refusal (announced at once by screen
 * readers), 'success' for a confirmation.
 */
final class AlertView extends View
{
    public function __construct(
        private string $kind,
        private string $message,
    ) {
    }

    public function render(): string
    {
        $template = $this->kind === 'error'
            ? '<div class="alert alert-danger" role="alert">{{message}}</div>'
            : '<div class="alert alert-success" role="status">{{message}}</div>';
        return $this->fill($template, ['message' => $this->message]);
    }
}
