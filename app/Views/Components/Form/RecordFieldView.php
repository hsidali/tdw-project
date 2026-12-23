<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;
use App\Models\Field;
use App\Views\Components\Ui\ElementView;

/** Draws a Field with the form component of its kind. */
final class RecordFieldView extends View
{
    public function __construct(private Field $field, private string $value, private ?string $error)
    {
    }

    public function render(): string
    {
        return $this->input()->render();
    }

    private function input(): View
    {
        $f = $this->field;
        $label = $f->required || $f->kind === 'check' ? $f->label : $f->label . ' (facultatif)';
        $attributes = $f->required ? ['required' => true] : [];
        return match ($f->kind) {
            'textarea' => new TextareaFieldView($f->name, $label, $this->value, $this->error, $f->required, hint: $f->hint),
            'choice'   => new SelectFieldView($f->name, $label, $f->options, $this->value, $this->error, $f->required),
            'check'    => new ElementView('div', new CheckboxFieldView($f->name, $label, $this->value === '1'), 'mb-3'),
            'number'   => new FormFieldView($f->name, $label, 'number', $this->value, $this->error, $attributes + ['min' => $f->min, 'max' => $f->max], $f->hint),
            'decimal'  => new FormFieldView($f->name, $label, 'text', $this->value, $this->error, $attributes + ['inputmode' => 'decimal'], $f->hint),
            'date'     => new FormFieldView($f->name, $label, 'date', $this->value, $this->error, $attributes, $f->hint),
            default    => new FormFieldView($f->name, $label, $f->kind, $this->value, $this->error, $attributes + ['maxlength' => $f->max], $f->hint),
        };
    }
}
