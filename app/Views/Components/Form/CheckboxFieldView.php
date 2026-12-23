<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;

/** A checkbox with its label. Ticked, it sends value "1". */
final class CheckboxFieldView extends View
{
    public function __construct(private string $name, private string $label, private bool $checked)
    {
    }

    public function render(): string
    {
        return $this->fill(
            '<div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="{{name}}" name="{{name}}" value="1"{{checked}}>'
            . '<label class="form-check-label" for="{{name}}">{{label}}</label></div>',
            ['name' => $this->name, 'label' => $this->label, 'checked' => $this->checked ? new AttributeView('checked', true) : []],
        );
    }
}
