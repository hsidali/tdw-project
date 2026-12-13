<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Table\ProjectRowView;
use App\Views\Components\Table\TableView;
use App\Views\Components\Ui\PageHeaderView;

/** "My projects": the holder's own projects, archived ones shown only when the toggle is ticked. */
final class ProjectsView extends View
{
    /** @param array<int, array<string, mixed>> $projects */
    public function __construct(private array $projects, private bool $withArchived)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <a class="btn btn-primary" href="{{newUrl}}">Déclarer un projet</a>
    <form method="get" action="index.php" class="m-0">
        <input type="hidden" name="controller" value="project">
        <input type="hidden" name="action" value="index">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="archived" id="archived" value="1"{{checked}} onchange="this.form.submit()">
            <label class="form-check-label" for="archived">Afficher les projets archivés</label>
        </div>
        <noscript><button type="submit" class="btn btn-link btn-sm">Appliquer</button></noscript>
    </form>
</div>
{{table}}
HTML, [
            'header'  => new PageHeaderView('Mes projets', 'Les projets que vous portez, à tous les stades.'),
            'newUrl'  => Url::to('project', 'new'),
            'checked' => $this->withArchived ? ' checked' : '',
            'table'   => new TableView(
                ['Projet', 'Portée', 'Type', 'Programme', 'Créé le', 'État', 'Actions'],
                array_map(fn(array $p) => new ProjectRowView($p), $this->projects),
                'Mes projets',
                'Vous n\'avez déclaré aucun projet.',
            ),
        ]);
    }
}
