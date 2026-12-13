<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;

/** One HTML attribute with a leading space: ` name="value"`, or ` name` alone when $value is true. */
final class AttributeView extends View
{
    public function __construct(
        private string $name,
        private string|int|bool $value,
    ) {
    }

    public function render(): string
    {
        if ($this->value === true) {
            return $this->fill(' {{name}}', ['name' => $this->name]);
        }
        return $this->fill(' {{name}}="{{value}}"', ['name' => $this->name, 'value' => (string) $this->value]);
    }
}
