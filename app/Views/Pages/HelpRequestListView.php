<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/**
 * The help requests of one intention or project, each with its status and the
 * handler's note, and the button that asks for more help when $askUrl is set.
 */
final class HelpRequestListView extends View
{
    /** @param array<int, array<string, mixed>> $requests rows of help_request */
    public function __construct(private array $requests, private ?string $askUrl)
    {
    }

    public function render(): string
    {
        $items = [];
        foreach ($this->requests as $r) {
            $items[] = new HelpRequestItemView($r);
        }
        return $this->fill(<<<'HTML'
<ul class="list-unstyled mb-2">{{items}}</ul>
{{ask}}
HTML, [
            'items' => $items,
            'ask'   => $this->askUrl === null ? [] : new ButtonLinkView($this->askUrl, 'Demander de l\'aide', 'btn btn-outline-primary btn-sm'),
        ]);
    }
}
