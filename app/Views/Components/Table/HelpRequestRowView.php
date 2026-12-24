<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Models\HelpRequest;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Ui\StatusPillView;

/** One help request of the manager's institution, with the form that marks it contacted or closed. */
final class HelpRequestRowView extends View
{
    /** @param array<string, mixed> $request one row of HelpRequest::forInstitution() */
    public function __construct(private array $request, private string $csrfToken)
    {
    }

    public function render(): string
    {
        $r = $this->request;
        $id = (int) $r['id'];
        $buttons = [];
        if ($r['status'] === 'open') {
            $buttons[] = new HelpStatusButtonView('contacted', 'Marquer contactée', 'btn btn-outline-primary btn-sm');
        }
        if ($r['status'] !== 'closed') {
            $buttons[] = new HelpStatusButtonView('closed', 'Clôturer', 'btn btn-outline-secondary btn-sm');
        }
        $action = $buttons === [] ? ($r['handler_note'] === null ? '—' : ['Réponse : ', $r['handler_note']]) : new HelpUpdateFormView(
            Url::to('help', 'update', ['id' => $id]), new CsrfFieldView($this->csrfToken), $id, $buttons,
        );

        return $this->fill(<<<'HTML'
<tr>
    <td><strong>{{parent}}</strong><br><span class="text-body-secondary small">{{kind}} · {{holder}}</span></td>
    <td>{{need}}</td>
    <td>{{message}}</td>
    <td>{{created}}</td>
    <td>{{state}}</td>
    <td>{{action}}</td>
</tr>
HTML, [
            'parent'  => $r['parent_title'],
            'kind'    => $r['intention_id'] === null ? 'Projet' : 'Intention',
            'holder'  => $r['holder_name'] ?? '—',
            'need'    => HelpRequest::NEEDS[$r['help_need']] ?? $r['help_need'],
            'message' => $r['message'],
            'created' => new DateView($r['created_at']),
            'state'   => new StatusPillView($r['status']),
            'action'  => $action,
        ]);
    }
}
