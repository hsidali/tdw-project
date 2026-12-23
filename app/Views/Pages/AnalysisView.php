<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AnalysisFilters;
use App\Views\Components\Ui\PageHeaderView;
use App\Views\Components\Ui\TabLinkView;

/**
 * The frame of the three pages of the analysis: title, tabs, filters, then
 * the charts or a list. A tab keeps the filters in use.
 */
final class AnalysisView extends View
{
    /** action => tab, introduction */
    private const TABS = [
        'index'    => ['Causes et besoins', 'Chaque cas compte le jour de l\'abandon, de l\'archivage ou de la décision.'],
        'help'     => ['Demandes d\'aide', 'Les demandes des porteurs, en lecture seule, par date de demande.'],
        'feedback' => ['Retours d\'évaluateurs', 'Les commentaires et recommandations reçus, par date de réception.'],
    ];

    public function __construct(
        private string $action,
        private bool $national,
        private bool $withHelp,
        private AnalysisFilters $filters,
        private View $form,
        private View $content,
    ) {
    }

    public function render(): string
    {
        $tabs = [];
        foreach (self::TABS as $action => [$label]) {
            if ($action !== 'help' || $this->withHelp) {
                $tabs[] = new TabLinkView(Url::to('analysis', $action, $this->filters->toQuery()), $label, $action === $this->action);
            }
        }
        return $this->fill(<<<'HTML'
{{header}}
<nav class="d-flex flex-wrap gap-2 mb-3" id="analysis-tabs" aria-label="Pages de l'analyse">{{tabs}}</nav>
{{form}}
<div id="table-results" aria-live="polite">{{content}}</div>
<script src="assets/js/analysis-tabs.js" defer></script>
HTML, [
            'header' => new PageHeaderView(
                $this->national ? 'Analyse des échecs et des besoins d\'aide' : 'Échecs et besoins d\'aide de l\'établissement',
                self::TABS[$this->action][1],
            ),
            'tabs' => $tabs,
            'form' => $this->form,
            'content' => $this->content,
        ]);
    }
}
