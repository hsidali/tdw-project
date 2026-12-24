<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Models\HelpRequest;
use App\Views\Components\Ui\StatusPillView;

/** One help request in a holder's list: its need, status, date and the handler's note. */
final class HelpRequestItemView extends View
{
    /** @param array<string, mixed> $request */
    public function __construct(private array $request)
    {
    }

    public function render(): string
    {
        $r = $this->request;
        return $this->fill(<<<'HTML'
<li class="mb-1">{{need}} {{state}} <span class="text-body-secondary small">depuis le {{date}}</span>{{note}}</li>
HTML, [
            'need'  => HelpRequest::NEEDS[$r['help_need']] ?? $r['help_need'],
            'state' => new StatusPillView($r['status']),
            'date'  => new DateView($r['created_at']),
            'note'  => $r['handler_note'] === null ? '' : new HelpNoteView($r['handler_note']),
        ]);
    }
}
