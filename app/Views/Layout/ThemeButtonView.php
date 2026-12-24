<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/** The round button that switches between the light and the dark theme (assets/js/theme.js). */
final class ThemeButtonView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<button type="button" class="btn btn-outline-secondary icon-button" data-theme-toggle aria-label="{{label}}" title="{{label}}">
    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor"/></svg>
</button>
HTML, ['label' => 'Changer de thème : clair ou sombre']);
    }
}
