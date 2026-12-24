<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** One line of an AuditValuesView. */
final class AuditValueRowView extends View
{
    public function __construct(private string $column, private string $old, private string $new)
    {
    }

    public function render(): string
    {
        return $this->fill('<tr><th scope="row">{{column}}</th><td>{{old}}</td><td>{{new}}</td></tr>', [
            'column' => $this->column, 'old' => $this->old, 'new' => $this->new,
        ]);
    }
}
