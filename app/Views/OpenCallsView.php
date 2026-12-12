<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/** The public list of open calls. */
final class OpenCallsView extends View
{
    /**
     * @param string $intro the introduction text, from the `setting` table
     * @param array<int, array<string, mixed>> $calls as returned by Call::openOn()
     */
    public function __construct(
        private string $intro,
        private array $calls,
    ) {
    }

    public function render(): string
    {
        return $this->fill('{{header}}{{table}}', [
            'header' => new PageHeaderView('Appels ouverts', $this->intro),
            'table'  => new TableView(
                ['Appel', 'Programme', 'Date limite'],
                array_map(fn(array $call) => new OpenCallRowView($call), $this->calls),
                'Appels ouverts, du plus urgent au moins urgent',
                'Aucun appel ouvert pour le moment.',
            ),
        ]);
    }
}
