<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/**
 * One entry of the menu, marked for screen readers too: $current is 'page'
 * when it is the page shown, 'true' when the page shown belongs to its
 * section, null otherwise.
 */
final class NavLinkView extends View
{
    public function __construct(
        private string $href,
        private string $label,
        private ?string $current,
    ) {
    }

    public function render(): string
    {
        $template = $this->current !== null
            ? '<li class="nav-item"><a class="nav-link active" href="{{href}}" aria-current="{{current}}">{{label}}</a></li>'
            : '<li class="nav-item"><a class="nav-link" href="{{href}}">{{label}}</a></li>';
        return $this->fill($template, ['href' => $this->href, 'label' => $this->label, 'current' => $this->current]);
    }
}
