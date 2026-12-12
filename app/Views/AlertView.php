<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/** A message box: 'error' for a refusal, 'success' for a confirmation. */
final class AlertView extends View
{
    public function __construct(
        private string $kind,
        private string $message,
    ) {
    }

    public function render(): string
    {
        return $this->fill(
            '<p class="alert alert-{{kind}}" role="{{role}}">{{message}}</p>',
            ['kind' => $this->kind, 'role' => $this->kind === 'error' ? 'alert' : 'status', 'message' => $this->message]
        );
    }
}
