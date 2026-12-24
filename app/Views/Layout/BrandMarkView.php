<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/** The small logo in front of the site name in the header: a line of three stops, the last one reached. Decorative. */
final class BrandMarkView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<svg class="brand-mark" viewBox="0 0 32 32" width="32" height="32" aria-hidden="true" focusable="false">
    <rect width="32" height="32" rx="8.5" fill="currentColor"/>
    <g class="mark-line" fill="none" stroke-width="2.4" stroke-linecap="round">
        <circle cx="8.6" cy="22.6" r="2.4"/><circle cx="16" cy="14.6" r="2.4"/><path d="M10.4 20.7l3.8-4.2M17.8 12.8l2.6-2.9"/>
    </g>
    <circle class="mark-end" cx="23" cy="8.8" r="4"/>
</svg>
HTML, []);
    }
}
