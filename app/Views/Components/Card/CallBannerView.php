<?php
declare(strict_types=1);

namespace App\Views\Components\Card;

use App\Core\View;
use App\Views\Components\Ui\RawSvgView;

/**
 * The "picture" of a call card: a coloured banner (one of four palettes,
 * picked from the program so a program always looks the same) with a
 * drawing that depends on its scope, and the program's acronym on top.
 */
final class CallBannerView extends View
{
    public function __construct(
        private int $programId,
        private string $acronym,
        private ?string $scope,
    ) {
    }

    public function render(): string
    {
        $art = $this->scope === 'national'
            ? '<g fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 120 L90 40 L170 90 L250 30 L330 100 L380 60"/><path d="M0 150 L80 100 L160 140 L240 80 L320 130 L400 90"/></g><g fill="currentColor"><circle cx="90" cy="40" r="5"/><circle cx="250" cy="30" r="5"/><circle cx="330" cy="100" r="5"/></g>'
            : '<g fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="300" cy="80" r="70"/><ellipse cx="300" cy="80" rx="70" ry="26"/><ellipse cx="300" cy="80" rx="26" ry="70"/></g><g fill="currentColor"><circle cx="60" cy="40" r="4"/><circle cx="120" cy="110" r="3"/><circle cx="190" cy="50" r="5"/></g>';

        return $this->fill(<<<'HTML'
<div class="call-banner call-banner-{{palette}}">
    <svg viewBox="0 0 400 160" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">{{art}}</svg>
    <span class="call-banner-acronym">{{acronym}}</span>
</div>
HTML, [
            'palette' => (string) ($this->programId % 4),
            'art'     => new RawSvgView($art),
            'acronym' => $this->acronym,
        ]);
    }
}
