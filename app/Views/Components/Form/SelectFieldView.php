<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;

/**
 * A drop-down list with its label, an empty first choice and its error,
 * built like FormFieldView.
 *
 *     new SelectFieldView('institution_id', 'Établissement', [1 => 'ESI — École…'], $selected, $errors['institution_id'] ?? null);
 */
final class SelectFieldView extends View
{
    /** @param array<int, string> $options value => label */
    public function __construct(
        private string $name,
        private string $label,
        private array $options,
        private ?string $selected = null,
        private ?string $error = null,
        private bool $required = true,
        /** @var array<int, array<string, string|int>> value => extra attributes of that option */
        private array $optionAttributes = [],
        /** The label of the empty first choice; null for a list that always has a value. */
        private ?string $placeholder = 'Choisir…',
    ) {
    }

    public function render(): string
    {
        $attributes = [];
        if ($this->required) {
            $attributes[] = new AttributeView('required', true);
        }
        if ($this->error !== null) {
            $attributes[] = new AttributeView('aria-invalid', 'true');
            $attributes[] = new AttributeView('aria-describedby', $this->name . '-error');
        }

        $options = $this->placeholder === null ? [] : [new OptionView('', $this->placeholder, false)];
        foreach ($this->options as $value => $label) {
            $options[] = new OptionView((string) $value, $label, (string) $value === $this->selected, $this->optionAttributes[$value] ?? []);
        }

        $template = '<div class="mb-3"><label class="form-label" for="{{name}}">{{label}}</label>'
            . '<select class="{{class}}" id="{{name}}" name="{{name}}"{{attributes}}>{{options}}</select>';
        if ($this->error !== null) {
            $template .= '<div class="invalid-feedback" id="{{name}}-error">{{error}}</div>';
        }
        $template .= '</div>';

        return $this->fill($template, [
            'name'       => $this->name,
            'label'      => $this->label,
            'class'      => $this->error === null ? 'form-select' : 'form-select is-invalid',
            'attributes' => $attributes,
            'options'    => $options,
            'error'      => $this->error,
        ]);
    }
}
