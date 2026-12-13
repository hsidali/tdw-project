<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\CsrfFieldView;

/** A button of a table row: a link to a page ('link') or a one-button form that posts ('post'). */
final class IntentionActionView extends View
{
    public function __construct(
        private string $kind,
        private string $url,
        private string $label,
        private string $class,
        private string $csrfToken,
        /** When set, the form asks for this confirmation (a pop-up) before it posts. */
        private ?string $confirm = null,
    ) {
    }

    public function render(): string
    {
        if ($this->kind === 'link') {
            return $this->fill('<a class="{{class}}" href="{{url}}">{{label}}</a>', [
                'class' => $this->class, 'url' => $this->url, 'label' => $this->label,
            ]);
        }
        return $this->fill(<<<'HTML'
<form method="post" action="{{url}}" class="m-0"{{confirm}}>
    {{csrf}}
    <button type="submit" class="{{class}}">{{label}}</button>
</form>
HTML, [
            'url' => $this->url, 'class' => $this->class, 'label' => $this->label,
            'csrf' => new CsrfFieldView($this->csrfToken),
            'confirm' => $this->confirm === null ? [] : new AttributeView('data-confirm', $this->confirm),
        ]);
    }
}
