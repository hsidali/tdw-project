<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/** One entry of the main menu; the current page is marked for screen readers too. */
final class NavLinkView extends View
{
    public function __construct(
        private string $href,
        private string $label,
        private bool $current,
    ) {
    }

    public function render(): string
    {
        $template = $this->current
            ? '<li class="nav-item"><a class="nav-link active" href="{{href}}" aria-current="page">{{label}}</a></li>'
            : '<li class="nav-item"><a class="nav-link" href="{{href}}">{{label}}</a></li>';
        return $this->fill($template, ['href' => $this->href, 'label' => $this->label]);
    }
}
