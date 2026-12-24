<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;
use DateTimeImmutable;

/** One sheet of the folder: a call, under the tab of its program. */
final class SheetView extends View
{
    /** @param array<string, mixed> $call one row of Call::openOn() */
    public function __construct(private array $call)
    {
    }

    public function render(): string
    {
        $c = $this->call;
        return $this->fill('<span class="sheet program-{{color}}"><span class="sheet-tab">{{program}}</span><span class="sheet-title">{{title}}</span><span class="sheet-date">{{deadline}}</span></span>', [
            'color'    => (string) ($c['program_id'] % 6),
            'program'  => $c['program_acronym'] !== '' ? $c['program_acronym'] : $c['program_name'],
            'title'    => $c['title'],
            'deadline' => $c['deadline'] === null ? 'Sans date limite' : (new DateTimeImmutable($c['deadline']))->format('d/m/Y'),
        ]);
    }
}
