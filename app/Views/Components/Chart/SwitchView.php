<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;
use App\Views\Components\Form\AttributeView;

/**
 * A row of buttons of which one is pressed, to change what a chart shows.
 *
 *     new SwitchView('group', 'Regrouper', ['programs' => 'Programme', 'regions' => 'Région'], ['regions']);
 */
final class SwitchView extends View
{
    /**
     * @param array<string, string> $choices  value => label, the first one pressed
     * @param array<int, string>    $national the values that only make sense for the whole country (the script hides them otherwise)
     */
    public function __construct(private string $name, private string $label, private array $choices, private array $national = [])
    {
    }

    public function render(): string
    {
        $buttons = [];
        foreach ($this->choices as $value => $label) {
            $buttons[] = new SwitchButtonView($value, $label, $value === array_key_first($this->choices), in_array($value, $this->national, true));
        }
        return $this->fill('<div class="btn-group btn-group-sm chart-switch" role="group" aria-label="{{label}}"{{name}}>{{buttons}}</div>', [
            'label' => $this->label, 'name' => new AttributeView('data-switch', $this->name), 'buttons' => $buttons,
        ]);
    }
}
