<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/**
 * A message box: 'error' for a refusal (announced at once by screen
 * readers), 'success' for a confirmation, 'info' for a neutral remark.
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
        $class = ['error' => 'alert-danger', 'info' => 'alert-info'][$this->kind] ?? 'alert-success';
        $template = '<div class="alert ' . $class . '" role="' . ($this->kind === 'error' ? 'alert' : 'status') . '">{{message}}</div>';
        return $this->fill($template, ['message' => $this->message]);
    }
}
