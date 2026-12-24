<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Account;
use App\Models\AuditFilters;
use App\Models\AuditTable;
use App\Views\Components\Table\AuditValuesView;
use App\Views\Components\Table\PagedTableView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;
use DateTimeImmutable;

/** The entries of the audit log. A record's name leads to everything the log has on it. */
final class AuditResultsView extends View
{
    /** @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from AuditTable::search() */
    public function __construct(private array $found, private AuditFilters $filters)
    {
    }

    public function render(): string
    {
        return (new PagedTableView(
            [
                'Date' => fn(array $e) => (new DateTimeImmutable($e['created_at']))->format('d/m/Y H:i:s'),
                'Compte' => fn(array $e) => $this->account($e),
                'Action' => fn(array $e) => AuditTable::ACTIONS[$e['action']] ?? $e['action'],
                'Élément' => fn(array $e) => $this->record($e),
                'Valeurs' => fn(array $e) => new AuditValuesView($e['old_values'], $e['new_values']),
                'Adresse IP' => fn(array $e) => $e['ip'],
            ],
            $this->found, ['entrée', 'entrées'], 'Journal d\'audit', 'Aucune entrée ne correspond.',
            fn(int $page) => Url::to('audit', 'index', $this->filters->toQuery() + ['page' => $page]),
        ))->render();
    }

    /** Who acted, with the role they had then. */
    private function account(array $entry): string|array
    {
        if ($entry['account_id'] === null) {
            return '—';
        }
        return [
            $entry['full_name'] . ' (' . $entry['username'] . ')',
            new ElementView('div', Account::roleLabel($entry['account_role']), 'small text-body-secondary'),
        ];
    }

    private function record(array $entry): string|View
    {
        $type = AuditTable::TYPES[$entry['entity_type']] ?? $entry['entity_type'] ?? '—';
        return $entry['entity_id'] === null ? $type
            : new LinkView(Url::to('audit', 'index', ['type' => $entry['entity_type'], 'record' => $entry['entity_id']]), $type . ' nº ' . $entry['entity_id']);
    }
}
