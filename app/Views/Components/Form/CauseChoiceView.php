<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\View;

/**
 * One failure cause in a form: a checkbox to choose it and a radio button
 * to make it the primary one. The "Other" cause also takes a free text.
 */
final class CauseChoiceView extends View
{
    /** @param array{id: int, label: string, description: string, is_other: bool} $cause */
    public function __construct(
        private array $cause,
        private bool $checked,
        private bool $primary,
        private string $otherText,
    ) {
    }

    public function render(): string
    {
        $id = $this->cause['id'];
        $template = <<<'HTML'
<div class="cause-choice mb-2">
    <div class="d-flex flex-wrap align-items-center gap-3">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="causes[]" id="cause-{{id}}" value="{{id}}"{{checked}}>
            <label class="form-check-label" for="cause-{{id}}">{{label}}</label>
        </div>
        <div class="form-check mb-0 ms-auto">
            <input class="form-check-input" type="radio" name="primary" id="primary-{{id}}" value="{{id}}"{{primary}}>
            <label class="form-check-label" for="primary-{{id}}">Cause principale</label>
        </div>
    </div>
    <div class="form-text">{{description}}</div>
HTML;
        if ($this->cause['is_other']) {
            $template .= '<input class="form-control mt-1" type="text" name="other_text" maxlength="500"'
                . ' aria-label="Précisez l\'autre cause" placeholder="Précisez" value="{{otherText}}">';
        }
        $template .= '</div>';

        return $this->fill($template, [
            'id'          => $id,
            'label'       => $this->cause['label'],
            'description' => $this->cause['description'],
            'checked'     => $this->checked ? new AttributeView('checked', true) : [],
            'primary'     => $this->primary ? new AttributeView('checked', true) : [],
            'otherText'   => $this->otherText,
        ]);
    }
}
