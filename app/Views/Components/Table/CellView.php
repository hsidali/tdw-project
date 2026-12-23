<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** One <td>. */
final class CellView extends View
{
    /** @param string|View|array<int, string|View> $content */
    public function __construct(private string|View|array $content)
    {
    }

    public function render(): string
    {
        return $this->fill('<td>{{content}}</td>', ['content' => $this->content]);
    }
}
