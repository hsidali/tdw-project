<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** A submit button that sends the status it moves a help request to. */
final class HelpStatusButtonView extends View
{
    public function __construct(private string $status, private string $label, private string $class)
    {
    }

    public function render(): string
    {
        return $this->fill('<button type="submit" name="status" value="{{status}}" class="{{class}}">{{label}}</button>',
            ['status' => $this->status, 'label' => $this->label, 'class' => $this->class]);
    }
}
