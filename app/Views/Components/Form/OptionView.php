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
        /** @var array<string, string|int> extra attributes, such as data-program */
        private array $attributes = [],
    ) {
    }

    public function render(): string
    {
        $extra = [];
        foreach ($this->attributes as $name => $value) {
            $extra[] = new AttributeView($name, $value);
        }
        return $this->fill('<option value="{{value}}"{{extra}}{{selected}}>{{label}}</option>', [
            'value'    => $this->value,
            'extra'    => $extra,
            'label'    => $this->label,
            'selected' => $this->selected ? new AttributeView('selected', true) : [],
        ]);
    }
}
