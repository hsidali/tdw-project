<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\ProjectPartner;
use App\Views\Components\Form\CsrfFieldView;

/** One partner of a project, with the button that removes it while the project is editable. */
final class PartnerRowView extends View
{
    /** @param array<string, mixed> $partner one row of ProjectPartner::forProject() */
    public function __construct(private array $partner, private int $projectId, private string $csrfToken, private bool $editable)
    {
    }

    public function render(): string
    {
        $p = $this->partner;
        return $this->fill(<<<'HTML'
<div class="d-flex justify-content-between align-items-center border-bottom py-2">
    <span><strong>{{name}}</strong> <span class="text-body-secondary">{{city}}, {{country}}</span> <span class="badge text-bg-secondary">{{role}}</span></span>
    {{remove}}
</div>
HTML, [
            'name' => $p['name'], 'city' => $p['city'], 'country' => $p['country'], 'role' => ProjectPartner::ROLES[$p['role']],
            'remove' => $this->editable ? new PostButtonView(
                Url::to('project', 'partner_remove', ['id' => $this->projectId, 'partner_id' => $p['partner_id']]), new CsrfFieldView($this->csrfToken),
                'Retirer', 'btn btn-outline-danger btn-sm', 'Retirer « ' . $p['name'] . ' » du projet ?',
            ) : '',
        ]);
    }
}
