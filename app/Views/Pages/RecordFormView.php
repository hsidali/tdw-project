<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Models\Field;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\RecordFieldView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\PageHeaderView;

/** The one form of the administration: it adds or edits any record described by a list of Field. */
final class RecordFormView extends View
{
    /**
     * @param Field[]               $fields
     * @param array<string, string> $typed  what to fill the form with, by field name
     * @param array<string, string> $errors error messages by field name
     */
    public function __construct(
        private string $title,
        private string $csrfToken,
        private string $action,
        private string $cancel,
        private array $fields,
        private array $typed,
        private array $errors,
        /** Shown under the form: what is saved apart from it, such as a logo. */
        private ?View $below = null,
        /** What the pop-up asks before saving, when saving cannot be taken back. */
        private ?string $confirm = null,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
<form method="post" action="{{action}}"{{confirm}} novalidate>
    {{csrf}}
    {{fields}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        {{cancel}}
    </div>
</form>
{{below}}
{{modal}}
HTML, [
            'header' => new PageHeaderView($this->title),
            'action' => $this->action,
            'csrf'   => new CsrfFieldView($this->csrfToken),
            'fields' => array_map(
                fn(Field $f) => new RecordFieldView($f, $this->typed[$f->name] ?? '', $this->errors[$f->name] ?? null),
                $this->fields,
            ),
            'cancel' => new ButtonLinkView($this->cancel, 'Annuler', 'btn btn-outline-secondary'),
            'below'  => $this->below ?? [],
            'confirm' => $this->confirm === null ? [] : new AttributeView('data-confirm', $this->confirm),
            'modal'  => $this->confirm === null ? [] : new ConfirmModalView(),
        ]);
    }
}
