<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/** The table of open calls, or a short message when there is none. */
final class OpenCallsTableView extends View
{
    /** @param array<int, array<string, mixed>> $calls as returned by Call::openOn() */
    public function __construct(private array $calls)
    {
    }

    public function render(): string
    {
        if ($this->calls === []) {
            return $this->fill('<p class="empty">Aucun appel ouvert pour le moment.</p>', []);
        }
        return $this->fill(<<<'HTML'
<table class="table">
    <thead><tr><th>Appel</th><th>Programme</th><th>Date limite</th></tr></thead>
    <tbody>{{rows}}</tbody>
</table>
HTML, ['rows' => array_map(fn(array $call) => new OpenCallRowView($call), $this->calls)]);
    }
}
