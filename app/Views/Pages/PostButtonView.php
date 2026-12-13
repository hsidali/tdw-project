<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** A button that posts an empty form (with its CSRF field) to $action. */
final class PostButtonView extends View
{
    public function __construct(private string $action, private View $csrf, private string $label, private string $class)
    {
    }

    public function render(): string
    {
        return $this->fill('<form method="post" action="{{action}}" class="m-0">{{csrf}}<button type="submit" class="{{class}}">{{label}}</button></form>', [
            'action' => $this->action, 'csrf' => $this->csrf, 'label' => $this->label, 'class' => $this->class,
        ]);
    }
}
