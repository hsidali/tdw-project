<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;
use App\Views\Components\Form\AttributeView;

/** One button of a SwitchView. */
final class SwitchButtonView extends View
{
    public function __construct(private string $value, private string $label, private bool $pressed, private bool $national)
    {
    }

    public function render(): string
    {
        return $this->fill('<button type="button" class="btn" value="{{value}}" aria-pressed="{{pressed}}"{{national}}>{{label}}</button>', [
            'value' => $this->value, 'label' => $this->label, 'pressed' => $this->pressed ? 'true' : 'false',
            'national' => $this->national ? new AttributeView('data-national-only', true) : [],
        ]);
    }
}
