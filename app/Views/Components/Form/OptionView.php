<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;

/** One <option> of a drop-down list. */
final class OptionView extends View
{
    public function __construct(
        private string $value,
        private string $label,
        private bool $selected,
    ) {
    }

    public function render(): string
    {
        return $this->fill('<option value="{{value}}"{{selected}}>{{label}}</option>', [
            'value'    => $this->value,
            'label'    => $this->label,
            'selected' => $this->selected ? new AttributeView('selected', true) : [],
        ]);
    }
}
