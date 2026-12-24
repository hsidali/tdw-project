<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/** One titled group of entries in the sidebar. */
final class MenuGroupView extends View
{
    /** @param array<string, NavLinkView> $links by route */
    public function __construct(private string $id, private string $title, private array $links)
    {
    }

    public function render(): string
    {
        return $this->fill(
            '<div class="sidebar-group"><p class="sidebar-title" id="{{id}}">{{title}}</p><ul class="nav flex-column" aria-labelledby="{{id}}">{{links}}</ul></div>',
            ['id' => $this->id, 'title' => $this->title, 'links' => $this->links],
        );
    }
}
