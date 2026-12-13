<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** One column header of a TableView. */
final class HeaderCellView extends View
{
    public function __construct(private string $label)
    {
    }

    public function render(): string
    {
        return $this->fill('<th scope="col">{{label}}</th>', ['label' => $this->label]);
    }
}
