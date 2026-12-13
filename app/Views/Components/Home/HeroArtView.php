<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;

/** The decorative drawing behind the home hero: a globe of meridians and orbiting dots. Hidden from screen readers. */
final class HeroArtView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<svg class="hero-art" viewBox="0 0 400 400" aria-hidden="true" focusable="false">
    <g fill="none" stroke="currentColor" stroke-width="1.5">
        <circle cx="200" cy="200" r="150"/>
        <ellipse cx="200" cy="200" rx="150" ry="55"/>
        <ellipse cx="200" cy="200" rx="55" ry="150"/>
        <ellipse cx="200" cy="200" rx="105" ry="150"/>
        <line x1="50" y1="200" x2="350" y2="200"/>
        <circle cx="200" cy="200" r="185" stroke-dasharray="3 9"/>
    </g>
    <g fill="currentColor">
        <circle cx="320" cy="92" r="7"/><circle cx="96" cy="146" r="5"/>
        <circle cx="262" cy="318" r="6"/><circle cx="150" cy="40" r="4"/><circle cx="352" cy="226" r="4"/>
    </g>
</svg>
HTML, []);
    }
}
