<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/** The small logo in front of the site name in the header: a white globe on the brand colour. Decorative. */
final class BrandMarkView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<svg class="brand-mark" viewBox="0 0 32 32" width="30" height="30" aria-hidden="true" focusable="false">
    <g fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="16" cy="16" r="12"/><ellipse cx="16" cy="16" rx="12" ry="4.6"/><ellipse cx="16" cy="16" rx="4.6" ry="12"/>
    </g>
</svg>
HTML, []);
    }
}
