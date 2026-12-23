<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Field;
use App\Models\ReferenceModel;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Table\PagedTableView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\PageHeaderView;
use App\Views\Components\Ui\StatusPillView;
use App\Views\Components\Ui\TabLinkView;

/** The list of any reference table: a tab per table, the listed fields as columns, and the actions on each record. */
final class ReferenceListView extends View
{
    /**
     * @param array<string, string> $tabs   ?table= => title
     * @param class-string<ReferenceModel> $model the table shown, for its names and what it allows
     * @param Field[] $fields its fields
     * @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found
     * @param array<string, mixed>|null $kept the record whose deletion was just refused, and why
     */
    public function __construct(
        private string $csrfToken,
        private array $tabs,
        private string $table,
        private string $model,
        private array $fields,
        private array $found,
        private ?array $kept = null,
        private string $reason = '',
    ) {
    }

    public function render(): string
    {
        $tabs = [];
        foreach ($this->tabs as $table => $title) {
            $tabs[] = new TabLinkView(Url::to('reference', 'index', ['table' => $table]), $title, $table === $this->table);
        }
        return $this->fill(<<<'HTML'
{{header}}
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Tables de référence">{{tabs}}</nav>
{{refusal}}
<p>{{add}}</p>
{{table}}
{{modal}}
HTML, [
            'header'  => new PageHeaderView('Données de référence', 'Les listes utilisées par les formulaires, les filtres et les statistiques.'),
            'tabs'    => $tabs,
            'refusal' => $this->kept === null ? [] : $this->refusal($this->kept),
            'add'     => new ButtonLinkView(Url::to('reference', 'new', ['table' => $this->table]), 'Ajouter', 'btn btn-primary'),
            'table'   => new PagedTableView(
                $this->columns(), $this->found, ['élément', 'éléments'], $this->model::TITLE, 'Aucun élément.',
                fn(int $page) => Url::to('reference', 'index', ['table' => $this->table, 'page' => $page]),
            ),
            'modal'   => new ConfirmModalView(),
        ]);
    }

    /** @return array<string, \Closure> */
    private function columns(): array
    {
        $columns = [];
        foreach ($this->fields as $field) {
            if ($field->listed) {
                $columns[$field->label] = fn(array $r) => $field->show($r[$field->name]);
            }
        }
        if ($this->model::CAN_DEACTIVATE) {
            $columns['État'] = fn(array $r) => new StatusPillView($r['is_active'] === 1 ? 'active' : 'inactive');
        }
        $columns['Actions'] = fn(array $r) => new ElementView('div', [
            new ButtonLinkView($this->url('edit', $r), 'Modifier', 'btn btn-sm btn-outline-primary'),
            $this->model::MERGE_KIND === null ? [] : new ButtonLinkView(Url::to('merge', 'index', ['kind' => $this->model::MERGE_KIND, 'duplicate' => $r['id']]), 'Fusionner', 'btn btn-sm btn-outline-secondary'),
            $this->activation($r),
            $this->button('delete', $r, 'Supprimer', 'btn btn-sm btn-outline-danger', 'Supprimer « ' . $r[$this->model::LABEL] . ' » ? Cet élément ne sera plus visible nulle part.'),
        ], 'd-flex gap-2');
        return $columns;
    }

    /** @return View[] why the deletion was refused, and the other way out when the table has one */
    private function refusal(array $record): array
    {
        $message = 'Suppression refusée : « ' . $record[$this->model::LABEL] . ' ». ' . $this->reason;
        if (!$this->model::CAN_DEACTIVATE || $record['is_active'] !== 1) {
            return [new AlertView('error', $message)];
        }
        return [
            new AlertView('error', $message . ' Vous pouvez le désactiver : il ne sera plus proposé, et rien de ce qui l\'utilise ne change.'),
            new ElementView('div', $this->deactivation($record, 'Désactiver plutôt', 'btn btn-outline-primary'), 'mb-3'),
        ];
    }

    /** @return View[] the button that deactivates or reactivates, in the tables that allow it */
    private function activation(array $record): array
    {
        if (!$this->model::CAN_DEACTIVATE) {
            return [];
        }
        return [$record['is_active'] === 1
            ? $this->deactivation($record, 'Désactiver', 'btn btn-sm btn-outline-secondary')
            : $this->button('activate', $record, 'Réactiver', 'btn btn-sm btn-outline-secondary')];
    }

    private function deactivation(array $record, string $label, string $class): View
    {
        return $this->button('deactivate', $record, $label, $class, 'Désactiver « ' . $record[$this->model::LABEL] . ' » ? Cet élément ne sera plus proposé, mais ce qui l\'utilise déjà ne change pas. Vous pourrez le réactiver.');
    }

    private function button(string $action, array $record, string $label, string $class, ?string $confirm = null): View
    {
        return new PostButtonView($this->url($action, $record), new CsrfFieldView($this->csrfToken), $label, $class, $confirm);
    }

    private function url(string $action, array $record): string
    {
        return Url::to('reference', $action, ['table' => $this->table, 'id' => $record['id']]);
    }
}
