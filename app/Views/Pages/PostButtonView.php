<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Form\AttributeView;

/** A button that posts an empty form (with its CSRF field) to $action, after a pop-up confirmation when $confirm is set. */
final class PostButtonView extends View
{
    public function __construct(private string $action, private View $csrf, private string $label, private string $class, private ?string $confirm = null)
    {
    }

    public function render(): string
    {
        return $this->fill('<form method="post" action="{{action}}" class="m-0"{{confirm}}>{{csrf}}<button type="submit" class="{{class}}">{{label}}</button></form>', [
            'action' => $this->action, 'csrf' => $this->csrf, 'label' => $this->label, 'class' => $this->class,
            'confirm' => $this->confirm === null ? [] : new AttributeView('data-confirm', $this->confirm),
        ]);
    }
}
