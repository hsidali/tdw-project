<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\EmptyStateView;

/**
 * A project's partners: the list (each can be removed while the project is
 * editable), the search-as-you-type form that adds an existing partner, and
 * the form that creates a new one. When the new partner already exists, the
 * existing one is offered instead. assets/js/partner-search.js fills the
 * search, by asking the server (Ajax).
 */
final class PartnersView extends View
{
    /**
     * @param array<string, mixed>             $project
     * @param array<int, array<string, mixed>> $partners  Rows of ProjectPartner::forProject().
     * @param array<int, string>               $countries id => name
     * @param array<string, string>            $typed     What the holder typed in the create form.
     * @param array<string, mixed>|null        $existing  The partner that already exists, when the creation was refused for that reason.
     */
    public function __construct(
        private string $csrfToken,
        private array $project,
        private array $partners,
        private array $countries,
        private bool $editable,
        private array $typed,
        private ?string $error,
        private ?array $existing,
    ) {
    }

    public function render(): string
    {
        $id = $this->project['id'];
        $rows = [];
        foreach ($this->partners as $p) {
            $rows[] = new PartnerRowView($p, $id, $this->csrfToken, $this->editable);
        }

        return $this->fill(<<<'HTML'
<h1 class="page-title">Partenaires</h1>
<p class="text-body-secondary">{{title}}</p>
{{error}}
{{offer}}
<div class="mb-4">{{rows}}</div>
{{forms}}
<p><a href="{{back}}">Retour au projet</a></p>
{{modal}}
HTML, [
            'title' => $this->project['title'],
            'error' => $this->error === null ? [] : new AlertView('error', $this->error),
            'offer' => $this->existing === null ? [] : new PartnerOfferView($this->csrfToken, $id, $this->existing, $this->typed['new_role'] ?? 'partner'),
            'rows'  => $rows === [] ? new EmptyStateView('Aucun partenaire pour le moment.') : $rows,
            'forms' => $this->editable ? new PartnerFormsView($this->csrfToken, $id, $this->countries, $this->typed, $this->error !== null && isset($this->typed['name'])) : new AlertView('error', 'Le projet a été soumis : ses partenaires ne se modifient plus.'),
            'back'  => Url::to('project', 'show', ['id' => $id]),
            'modal' => new ConfirmModalView(),
        ]);
    }
}
