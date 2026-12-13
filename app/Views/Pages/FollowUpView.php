<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Table\FollowUpRowView;
use App\Views\Components\Table\TableView;
use App\Views\Components\Ui\PageHeaderView;

/** "Needs follow-up": the institution's projects that have gone quiet, with the reason, each linking to its page. */
final class FollowUpView extends View
{
    /** @param array<int, array<string, mixed>> $projects rows of Project::needingFollowUp() */
    public function __construct(private array $projects, private int $quietDays, private int $pendingMonths)
    {
    }

    public function render(): string
    {
        return $this->fill('{{header}}{{table}}', [
            'header' => new PageHeaderView('À relancer', 'Les projets de votre établissement qui n\'ont pas bougé : ouvrez-en un pour agir à la place du porteur.'),
            'table'  => new TableView(
                ['Projet', 'Porteur', 'État', 'Pourquoi', ''],
                array_map(fn(array $p) => new FollowUpRowView($p, $this->quietDays, $this->pendingMonths), $this->projects),
                'Projets à relancer',
                'Aucun projet à relancer.',
            ),
        ]);
    }
}
