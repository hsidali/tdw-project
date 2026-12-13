<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/** A small tag: "National" or "International". */
final class ScopeTagView extends View
{
    public function __construct(private string $label)
    {
    }

    public function render(): string
    {
        return $this->fill('<span class="scope-tag">{{label}}</span>', ['label' => $this->label]);
    }
}
