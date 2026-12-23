<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Ui\StatusPillView;

/** One active or suspended holder, with the button that suspends or reactivates them. */
final class HolderRowView extends View
{
    /** @param array<string, mixed> $account one row of Account::activeAndSuspendedOf() */
    public function __construct(private array $account, private string $csrfToken)
    {
    }

    public function render(): string
    {
        $suspended = $this->account['status'] === 'suspended';
        return $this->fill(<<<'HTML'
<tr>
    <td>{{fullName}}</td>
    <td>{{username}}</td>
    <td>{{email}}</td>
    <td>{{state}}</td>
    <td>
        <form method="post" action="{{action}}" class="m-0"{{confirm}}>
            {{csrf}}
            <button type="submit" class="{{class}}">{{label}}</button>
        </form>
    </td>
</tr>
HTML, [
            'fullName' => $this->account['full_name'],
            'username' => $this->account['username'],
            'email'    => $this->account['email'],
            'state'    => new StatusPillView($this->account['status']),
            'action'   => Url::to('manager', $suspended ? 'reactivate' : 'suspend', ['id' => (int) $this->account['id']]),
            'confirm'  => $suspended ? [] : new AttributeView('data-confirm', 'Suspendre le compte de ' . $this->account['full_name'] . ' ? Cette personne ne pourra plus se connecter.'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
            'class'    => $suspended ? 'btn btn-success btn-sm' : 'btn btn-outline-danger btn-sm',
            'label'    => $suspended ? 'Réactiver' : 'Suspendre',
        ]);
    }
}
