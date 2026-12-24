<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;

/** One account waiting for approval: an Approve button and a Reject form that needs a reason. */
final class PendingAccountRowView extends View
{
    /** @param array<string, mixed> $account one row of Account::pendingOf() */
    public function __construct(
        private array $account,
        private string $csrfToken,
        private ?string $error,
        private string $typedReason,
    ) {
    }

    public function render(): string
    {
        $id = (int) $this->account['id'];
        return $this->fill(<<<'HTML'
<tr>
    <td>{{fullName}}</td>
    <td>{{username}}</td>
    <td>{{email}}</td>
    <td>
        <form method="post" action="{{approve}}" class="d-inline">
            {{csrf}}
            <button type="submit" class="btn btn-success btn-sm">Approuver</button>
        </form>
        <form method="post" action="{{reject}}" class="mt-2" data-confirm="{{confirm}}" novalidate>
            {{csrf}}
            {{reason}}
            <button type="submit" class="btn btn-outline-danger btn-sm">Refuser</button>
        </form>
    </td>
</tr>
HTML, [
            'fullName' => $this->account['full_name'],
            'username' => $this->account['username'],
            'email'    => $this->account['email'],
            'approve'  => Url::to('manager', 'approve', ['id' => $id]),
            'reject'   => Url::to('manager', 'reject', ['id' => $id]),
            'confirm'  => 'Refuser l\'inscription de ' . $this->account['full_name'] . ' ? Seul l\'administrateur pourra revenir sur ce refus.',
            'csrf'     => new CsrfFieldView($this->csrfToken),
            'reason'   => new FormFieldView('reason', 'Motif du refus', value: $this->typedReason, error: $this->error,
                attributes: ['required' => true, 'maxlength' => 500], id: "reason_$id"),
        ]);
    }
}
