<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;
use App\Views\Components\Form\AttributeView;

/** One link of a PaginationView; the current page is marked. Without an address, a plain text (« … »). */
final class PageLinkView extends View
{
    public function __construct(private ?string $href, private string $label, private bool $current = false)
    {
    }

    public function render(): string
    {
        if ($this->href === null) {
            return $this->fill('<li class="page-item disabled"><span class="page-link">{{label}}</span></li>', ['label' => $this->label]);
        }
        return $this->fill('<li class="{{class}}"><a class="page-link" href="{{href}}"{{aria}}>{{label}}</a></li>', [
            'class' => $this->current ? 'page-item active' : 'page-item',
            'href'  => $this->href,
            'label' => $this->label,
            'aria'  => $this->current ? new AttributeView('aria-current', 'page') : [],
        ]);
    }
}
