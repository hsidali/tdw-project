<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Card\CallCardView;
use App\Views\Components\Card\CardGridView;
use App\Views\Components\Ui\EmptyStateView;
use App\Views\Components\Ui\PageHeaderView;
use DateTimeImmutable;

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
        private DateTimeImmutable $today,
    ) {
    }

    public function render(): string
    {
        return $this->fill('{{header}}{{calls}}', [
            'header' => new PageHeaderView('Appels ouverts', $this->intro),
            'calls'  => $this->calls === []
                ? new EmptyStateView('Aucun appel ouvert pour le moment.')
                : new CardGridView(array_map(fn(array $call) => new CallCardView($call, $this->today), $this->calls)),
        ]);
    }
}
