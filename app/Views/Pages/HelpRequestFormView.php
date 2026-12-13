<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Models\HelpRequest;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Form\TextareaFieldView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\PageHeaderView;

/** The form that asks for help on an intention or a project. */
final class HelpRequestFormView extends View
{
    /** @param array<string, string> $typed what the holder typed: help_need and message */
    public function __construct(
        private string $csrfToken,
        private string $action,
        private string $parentTitle,
        private array $typed,
        private ?string $error,
        private string $backUrl,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
{{error}}
<form method="post" action="{{action}}" class="card card-body mb-3" novalidate>
    {{csrf}}{{need}}{{message}}
    <div><button type="submit" class="btn btn-primary">Envoyer la demande</button></div>
</form>
<p><a href="{{back}}">Annuler</a></p>
HTML, [
            'header'  => new PageHeaderView('Demander de l\'aide', $this->parentTitle),
            'error'   => $this->error === null ? [] : new AlertView('error', $this->error),
            'action'  => $this->action,
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'need'    => new SelectFieldView('help_need', 'De quelle aide avez-vous besoin ?', HelpRequest::NEEDS, $this->typed['help_need'] ?? null),
            'message' => new TextareaFieldView('message', 'Votre message', $this->typed['message'] ?? '', null, true, 5),
            'back'    => $this->backUrl,
        ]);
    }
}
