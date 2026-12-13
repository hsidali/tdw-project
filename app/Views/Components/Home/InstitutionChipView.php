<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;

/** One institution as a chip: its acronym, with the full name as a tooltip and for screen readers. */
final class InstitutionChipView extends View
{
    public function __construct(private string $acronym, private string $name)
    {
    }

    public function render(): string
    {
        return $this->fill('<li><abbr class="chip" title="{{name}}">{{acronym}}<span class="visually-hidden"> : {{name}}</span></abbr></li>', [
            'acronym' => $this->acronym !== '' ? $this->acronym : $this->name,
            'name'    => $this->name,
        ]);
    }
}
