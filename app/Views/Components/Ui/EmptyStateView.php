<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/** The message shown instead of a list or grid with nothing in it. */
final class EmptyStateView extends View
{
    public function __construct(private string $message)
    {
    }

    public function render(): string
    {
        return $this->fill('<p class="empty-state">{{message}}</p>', ['message' => $this->message]);
    }
}
