<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;

/** A value the form sends without showing it. */
final class HiddenFieldView extends View
{
    public function __construct(private string $name, private string $value)
    {
    }

    public function render(): string
    {
        return $this->fill('<input type="hidden" name="{{name}}" value="{{value}}">', ['name' => $this->name, 'value' => $this->value]);
    }
}
