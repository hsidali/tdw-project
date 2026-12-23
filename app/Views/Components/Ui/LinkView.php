<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/** A plain text link. */
final class LinkView extends View
{
    public function __construct(private string $href, private string $label)
    {
    }

    public function render(): string
    {
        return $this->fill('<a href="{{href}}">{{label}}</a>', ['href' => $this->href, 'label' => $this->label]);
    }
}
