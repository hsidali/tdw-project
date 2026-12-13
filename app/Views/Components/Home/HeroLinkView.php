<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;

/** A secondary button of the home hero (outlined in white, for the green background). */
final class HeroLinkView extends View
{
    public function __construct(private string $href, private string $label)
    {
    }

    public function render(): string
    {
        return $this->fill('<a class="btn btn-outline-light btn-lg" href="{{href}}">{{label}}</a>', [
            'href' => $this->href, 'label' => $this->label,
        ]);
    }
}
