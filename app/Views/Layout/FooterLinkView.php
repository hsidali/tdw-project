<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/** One link of the footer. */
final class FooterLinkView extends View
{
    public function __construct(private string $href, private string $label)
    {
    }

    public function render(): string
    {
        return $this->fill('<li><a href="{{href}}">{{label}}</a></li>', ['href' => $this->href, 'label' => $this->label]);
    }
}
