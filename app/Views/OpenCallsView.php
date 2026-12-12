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
        return $this->fill(<<<'HTML'
<section>
    <h1>Appels ouverts</h1>
    <p>{{intro}}</p>
    {{list}}
</section>
HTML, ['intro' => $this->intro, 'list' => new OpenCallsTableView($this->calls)]);
    }
}
