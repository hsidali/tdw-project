<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\Url;
use App\Core\View;

/** The drawing of the home page: a folder with the next calls in it, as sheets. One link to all the open calls. */
final class FolderView extends View
{
    /** @param array<int, array<string, mixed>> $calls Call::openOn() rows; the first three are shown */
    public function __construct(private array $calls)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<a class="folder" href="{{href}}" aria-label="Voir les appels ouverts">
    <span class="folder-back"></span>{{sheets}}
    <span class="folder-front"><span class="folder-label">Prochaines<br>échéances</span><svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false"><path d="M7 17L17 7M8.5 7H17v8.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
</a>
HTML, [
            'href'   => Url::to('call', 'open'),
            'sheets' => array_map(fn(array $call) => new SheetView($call), array_slice($this->calls, 0, 3)),
        ]);
    }
}
