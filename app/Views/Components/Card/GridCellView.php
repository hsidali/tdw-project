<?php
declare(strict_types=1);

namespace App\Views\Components\Card;

use App\Core\View;

/** One column of a CardGridView. */
final class GridCellView extends View
{
    public function __construct(private View $content)
    {
    }

    public function render(): string
    {
        return $this->fill('<div class="col">{{content}}</div>', ['content' => $this->content]);
    }
}
