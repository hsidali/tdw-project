<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/**
 * A fixed piece of SVG written in the code (never data from the database or
 * a visitor), so it is inserted as it is. Views are the only place raw
 * markup may come from.
 */
final class RawSvgView extends View
{
    public function __construct(private string $markup)
    {
    }

    public function render(): string
    {
        return $this->markup;
    }
}
