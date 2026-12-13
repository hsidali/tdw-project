<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** A link that looks like a button. */
final class ButtonLinkView extends View
{
    public function __construct(private string $href, private string $label, private string $class)
    {
    }

    public function render(): string
    {
        return $this->fill('<a class="{{class}}" href="{{href}}">{{label}}</a>', ['class' => $this->class, 'href' => $this->href, 'label' => $this->label]);
    }
}
