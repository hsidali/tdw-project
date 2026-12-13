<?php
declare(strict_types=1);

namespace App\Views\Components\Form;

use App\Core\Csrf;
use App\Core\View;

/** The hidden CSRF field that every form changing data must contain. */
final class CsrfFieldView extends View
{
    public function __construct(private string $token)
    {
    }

    public function render(): string
    {
        return $this->fill(
            '<input type="hidden" name="{{field}}" value="{{token}}">',
            ['field' => Csrf::FIELD, 'token' => $this->token]
        );
    }
}
