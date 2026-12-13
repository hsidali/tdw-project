<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\ProjectDocument;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;

/**
 * A project's documents: the list (download link, and a remove button while
 * the project is not submitted) and the form that adds one. After submission
 * the form only offers the decision documents.
 */
final class DocumentsView extends View
{
    /** @param array<int, array<string, mixed>> $documents Rows of ProjectDocument::forProject(). */
    public function __construct(
        private string $csrfToken,
        private array $project,
        private array $documents,
        private ?string $selectedType,
        /** False for a reader who may not act on the project: the list only, no remove button, no upload form. */
        private bool $canWork,
    ) {
    }

    public function render(): string
    {
        $removable = $this->canWork && in_array($this->project['status'], ['draft', 'preparation'], true);
        $csrf = new CsrfFieldView($this->csrfToken);
        $items = [];
        foreach ($this->documents as $document) {
            $items[] = new DocumentItemView($document, $removable ? new PostButtonView(
                Url::to('project', 'remove_document', ['id' => $document['id']]), $csrf, 'Retirer', 'btn btn-sm btn-outline-danger',
                'Retirer ce document ? Il ne sera plus listé.',
            ) : null);
        }
        $types = ProjectDocument::typesFor($this->project['status']);

        return $this->fill(<<<'HTML'
<h2 class="h5 mt-4">Documents</h2>
<ul class="list-unstyled">{{items}}</ul>
<p class="small text-body-secondary">{{empty}}</p>
{{form}}
HTML, [
            'items' => $items,
            'empty' => $items === [] ? 'Aucun document pour le moment.' : '',
            'form' => $this->canWork ? $this->fill(<<<'FORM'
<form method="post" action="{{action}}" enctype="multipart/form-data" class="card card-body mb-4" novalidate>
    <h3 class="h6">Ajouter un document</h3>
    {{csrf}}{{type}}{{file}}
    <div><button type="submit" class="btn btn-outline-primary">Envoyer</button></div>
</form>
FORM, [
                'action' => Url::to('project', 'upload', ['id' => $this->project['id']]),
                'csrf' => $csrf,
                'type' => new SelectFieldView('doc_type', 'Type de document', $types, $this->selectedType),
                'file' => new FormFieldView('document', 'Fichier', 'file', null, null, ['required' => true, 'accept' => '.pdf,.docx,.xlsx,.jpg,.jpeg,.png'],
                    'PDF, DOCX, XLSX, JPG ou PNG, 10 Mo au maximum.'),
            ]) : '',
        ]);
    }
}
