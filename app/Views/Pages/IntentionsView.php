<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Table\IntentionRowView;
use App\Views\Components\Table\TableView;
use App\Views\Components\Ui\PageHeaderView;

/** "My intentions": the holder's own ideas, archived ones shown only when the toggle is ticked. */
final class IntentionsView extends View
{
    /** @param array<int, array<string, mixed>> $intentions */
    public function __construct(
        private array $intentions,
        /** @var array<int, array<int, array<string, mixed>>> help requests by intention id */
        private array $help,
        private bool $withArchived,
        private string $csrfToken,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <a class="btn btn-primary" href="{{newUrl}}">Déclarer une intention</a>
    <form method="get" action="index.php" class="m-0">
        <input type="hidden" name="controller" value="intention">
        <input type="hidden" name="action" value="index">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="archived" id="archived" value="1"{{checked}} onchange="this.form.submit()">
            <label class="form-check-label" for="archived">Afficher les intentions archivées</label>
        </div>
        <noscript><button type="submit" class="btn btn-link btn-sm">Appliquer</button></noscript>
    </form>
</div>
{{table}}
{{modal}}
HTML, [
            'header'  => new PageHeaderView('Mes intentions', 'Vos idées de projet, avant qu\'elles ne deviennent des projets ou que vous les abandonniez.'),
            'modal'   => new ConfirmModalView(),
            'newUrl'  => Url::to('intention', 'new'),
            'checked' => $this->withArchived ? ' checked' : '',
            'table'   => new TableView(
                ['Intention', 'Portée', 'Type', 'Programme', 'Créée le', 'État', 'Actions'],
                array_map(fn(array $i) => new IntentionRowView($i, $this->help[$i['id']] ?? [], $this->csrfToken), $this->intentions),
                'Mes intentions',
                'Vous n\'avez déclaré aucune intention.',
            ),
        ]);
    }
}
