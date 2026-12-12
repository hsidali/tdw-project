<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/**
 * One form field: its label, the input, an optional hint, and its error.
 * With an error the input turns red (Bootstrap's is-invalid) and points to
 * the message with aria-describedby, so screen readers read it too.
 *
 *     new FormFieldView('phone', 'Téléphone', value: $phone, error: $errors['phone'] ?? null,
 *         attributes: ['maxlength' => 32, 'autocomplete' => 'tel']);
 *
 * A password field never gets its value back: leave $value null.
 */
final class FormFieldView extends View
{
    /** @param array<string, string|int|true> $attributes extra input attributes, true for a bare one (required) */
    public function __construct(
        private string $name,
        private string $label,
        private string $type = 'text',
        private ?string $value = null,
        private ?string $error = null,
        private array $attributes = [],
        private ?string $hint = null,
    ) {
    }

    public function render(): string
    {
        $attributes = [];
        if ($this->value !== null) {
            $attributes[] = new AttributeView('value', $this->value);
        }
        foreach ($this->attributes as $name => $value) {
            $attributes[] = new AttributeView($name, $value);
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

        // The template is code, so its optional parts are simply appended.
        $template = '<div class="mb-3"><label class="form-label" for="{{name}}">{{label}}</label>'
            . '<input class="{{class}}" type="{{type}}" id="{{name}}" name="{{name}}"{{attributes}}>';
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
            'type'       => $this->type,
            'attributes' => $attributes,
            'hint'       => $this->hint,
            'error'      => $this->error,
        ]);
    }
}
