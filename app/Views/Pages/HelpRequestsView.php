<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Table\HelpRequestRowView;
use App\Views\Components\Table\TableView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\PageHeaderView;
use App\Views\Components\Ui\TabLinkView;

/** The manager's list of the institution's help requests, filtered by status. */
final class HelpRequestsView extends View
{
    private const FILTERS = ['' => 'Toutes', 'open' => 'Ouvertes', 'contacted' => 'Contactées', 'closed' => 'Clôturées'];

    /** @param array<int, array<string, mixed>> $requests */
    public function __construct(private string $csrfToken, private array $requests, private string $status, private ?string $error)
    {
    }

    public function render(): string
    {
        $filters = [];
        foreach (self::FILTERS as $value => $label) {
            $filters[] = new TabLinkView(
                $value === '' ? Url::to('help', 'index') : Url::to('help', 'index', ['status' => $value]), $label, $value === $this->status,
            );
        }
        return $this->fill(<<<'HTML'
{{header}}
{{error}}
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Filtrer par état">{{filters}}</nav>
{{table}}
{{modal}}
HTML, [
            'header'  => new PageHeaderView('Demandes d\'aide', 'Les demandes des porteurs de votre établissement.'),
            'error'   => $this->error === null ? [] : new AlertView('error', $this->error),
            'filters' => $filters,
            'table'   => new TableView(
                ['Concerne', 'Besoin', 'Message', 'Demandée le', 'État', 'Action'],
                array_map(fn(array $r) => new HelpRequestRowView($r, $this->csrfToken), $this->requests),
                'Demandes d\'aide',
                'Aucune demande d\'aide.',
            ),
            'modal'   => new ConfirmModalView(),
        ]);
    }
}
