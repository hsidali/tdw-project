<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/** The line of a project made small for a table: five dashes, filled up to its state. Decorative: the pill says the state. */
final class TrackView extends View
{
    public function __construct(private string $status)
    {
    }

    public function render(): string
    {
        $done = ProjectLineView::position($this->status) + 1;
        return $this->fill('<span class="track tone-{{status}}" aria-hidden="true">' . str_repeat('<i class="on"></i>', $done) . str_repeat('<i></i>', 5 - $done) . '</span>', ['status' => $this->status]);
    }
}
