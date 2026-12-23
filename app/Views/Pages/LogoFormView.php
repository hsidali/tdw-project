<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Ui\LogoView;

/** The form that sends the logo of an institution or a partner, under the current one. */
final class LogoFormView extends View
{
    /** @param string|null $back where "cancel" goes, when the form is alone on its page */
    public function __construct(
        private string $csrfToken,
        private string $kind,
        private int $id,
        private ?string $current,
        private ?string $error = null,
        private ?string $back = null,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<form method="post" action="{{action}}" enctype="multipart/form-data" class="card card-body my-4" novalidate>
    <h2 class="h5">Logo</h2>
    <div class="mb-3">{{current}}</div>
    {{csrf}}{{file}}
    <div class="d-flex gap-2"><button type="submit" class="btn btn-outline-primary">Envoyer le logo</button>{{cancel}}</div>
</form>
HTML, [
            'action'  => Url::to('logo', 'upload', ['kind' => $this->kind, 'id' => $this->id]),
            'current' => $this->current === null ? 'Aucun logo pour le moment.' : new LogoView($this->kind, $this->id, $this->current),
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'file'    => new FormFieldView('logo', 'Image', 'file', null, $this->error, ['required' => true, 'accept' => '.jpg,.jpeg,.png'], 'JPG ou PNG, 10 Mo au maximum.'),
            'cancel'  => $this->back === null ? [] : new ButtonLinkView($this->back, 'Annuler', 'btn btn-outline-secondary'),
        ]);
    }
}
