<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;
use App\Views\Components\Ui\LogoView;

/** One institution of the list: its logo if it has one, its acronym and its full name. */
final class InstitutionChipView extends View
{
    public function __construct(private string $acronym, private string $name, private LogoView $logo)
    {
    }

    public function render(): string
    {
        return $this->fill('<li><abbr class="chip" title="{{name}}">{{logo}}{{acronym}}</abbr> <span>{{name}}</span></li>', [
            'acronym' => $this->acronym !== '' ? $this->acronym : $this->name,
            'logo'    => $this->logo,
            'name'    => $this->name,
        ]);
    }
}
