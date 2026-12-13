<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;

/** A multi-line text field with its label and its error, built like FormFieldView. */
final class TextareaFieldView extends View
{
    public function __construct(
        private string $name,
        private string $label,
        private string $value = '',
        private ?string $error = null,
        private bool $required = false,
        private int $rows = 4,
        private ?string $hint = null,
    ) {
    }

    public function render(): string
    {
        $attributes = [];
        if ($this->required) {
            $attributes[] = new AttributeView('required', true);
        }
        $describedBy = [];
        if ($this->hint !== null) {
            $describedBy[] = $this->name . '-hint';
        }
        if ($this->error !== null) {
            $attributes[] = new AttributeView('aria-invalid', 'true');
            $describedBy[] = $this->name . '-error';
        }
        if ($describedBy !== []) {
            $attributes[] = new AttributeView('aria-describedby', implode(' ', $describedBy));
        }

        $template = '<div class="mb-3"><label class="form-label" for="{{name}}">{{label}}</label>'
            . '<textarea class="{{class}}" id="{{name}}" name="{{name}}" rows="{{rows}}"{{attributes}}>{{value}}</textarea>';
        if ($this->hint !== null) {
            $template .= '<div class="form-text" id="{{name}}-hint">{{hint}}</div>';
        }
        if ($this->error !== null) {
            $template .= '<div class="invalid-feedback" id="{{name}}-error">{{error}}</div>';
        }
        $template .= '</div>';

        return $this->fill($template, [
            'name'       => $this->name,
            'label'      => $this->label,
            'class'      => $this->error === null ? 'form-control' : 'form-control is-invalid',
            'rows'       => $this->rows,
            'attributes' => $attributes,
            'value'      => $this->value,
            'hint'       => $this->hint,
            'error'      => $this->error,
        ]);
    }
}
