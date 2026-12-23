<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** The form of a help request row: an optional note and the buttons that move it forward. */
final class HelpUpdateFormView extends View
{
    /** @param View[] $buttons */
    public function __construct(private string $action, private View $csrf, private int $id, private array $buttons)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<form method="post" action="{{action}}" data-confirm="Clôturer cette demande ? Elle ne pourra plus être rouverte." data-confirm-field="status" data-confirm-value="closed" novalidate>
    {{csrf}}
    <label class="form-label small mb-1" for="note_{{id}}">Qui a aidé ? (facultatif)</label>
    <textarea class="form-control form-control-sm mb-2" id="note_{{id}}" name="note" rows="2" maxlength="1000"></textarea>
    <div class="d-flex flex-wrap gap-2">{{buttons}}</div>
</form>
HTML, ['action' => $this->action, 'csrf' => $this->csrf, 'id' => $this->id, 'buttons' => $this->buttons]);
    }
}
