<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;
use App\Views\Components\Form\AttributeView;

/** One link of a row of tabs (the pages of the analysis, the statuses of the help requests); the current one is marked. */
final class TabLinkView extends View
{
    public function __construct(private string $href, private string $label, private bool $current)
    {
    }

    public function render(): string
    {
        return $this->fill('<a class="{{class}}" href="{{href}}"{{aria}}>{{label}}</a>', [
            'class' => $this->current ? 'btn btn-primary btn-sm' : 'btn btn-outline-primary btn-sm',
            'href'  => $this->href,
            'label' => $this->label,
            'aria'  => $this->current ? new AttributeView('aria-current', 'page') : [],
        ]);
    }
}
