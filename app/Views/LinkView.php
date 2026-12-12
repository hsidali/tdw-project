<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/** A plain link. */
final class LinkView extends View
{
    public function __construct(
        private string $href,
        private string $label,
    ) {
    }

    public function render(): string
    {
        return $this->fill('<a href="{{href}}">{{label}}</a> ', ['href' => $this->href, 'label' => $this->label]);
    }
}
