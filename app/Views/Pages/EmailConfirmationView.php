<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\AlertView;

/** The page a confirmation link leads to: what happened to the account, or why the link was refused. */
final class EmailConfirmationView extends View
{
    public function __construct(
        private string $kind,       // 'success' or 'error'
        private string $message,
        private string $linkLabel,
        private string $linkUrl,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<h1 class="h3 mb-4">Confirmation de l'adresse e-mail</h1>
{{alert}}
<a class="btn btn-primary" href="{{url}}">{{label}}</a>
HTML, [
            'alert' => new AlertView($this->kind, $this->message),
            'url'   => $this->linkUrl,
            'label' => $this->linkLabel,
        ]);
    }
}
