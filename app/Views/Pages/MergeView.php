<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\PageHeaderView;
use App\Views\Components\Ui\TabLinkView;

/** The page that merges two calls, or two partners: which one to keep, which one is the duplicate. */
final class MergeView extends View
{
    /** kind => tab, intro */
    private const KINDS = [
        'call' => ['Appels', 'Les projets et les intentions du doublon passent à l\'appel gardé. Les deux appels sont du même programme.'],
        'partner' => ['Partenaires', 'Les projets du doublon passent au partenaire gardé. Un projet lié aux deux ne garde qu\'un lien.'],
    ];

    /** @param array<int, string> $choices from Mergeable::mergeChoices() */
    public function __construct(private string $csrfToken, private string $kind, private array $choices, private string $keep, private string $duplicate, private ?string $refusal)
    {
    }

    public function render(): string
    {
        $tabs = [];
        foreach (self::KINDS as $kind => [$label]) {
            $tabs[] = new TabLinkView(Url::to('merge', 'index', ['kind' => $kind]), $label, $kind === $this->kind);
        }
        return $this->fill(<<<'HTML'
{{header}}
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Ce que l'on fusionne">{{tabs}}</nav>
{{refusal}}
<form method="post" action="{{action}}" data-confirm="{{confirm}}" novalidate>
    {{csrf}}{{duplicate}}{{keep}}
    <button type="submit" class="btn btn-primary">Fusionner</button>
</form>
{{modal}}
HTML, [
            'header'    => new PageHeaderView('Fusion des doublons', self::KINDS[$this->kind][1]),
            'tabs'      => $tabs,
            'refusal'   => $this->refusal === null ? [] : new AlertView('error', $this->refusal),
            'action'    => Url::to('merge', 'index', ['kind' => $this->kind]),
            'confirm'   => 'Fusionner ces deux éléments ? Le doublon sera supprimé et tous ses projets passeront à l\'élément gardé. Une fusion ne s\'annule pas depuis cette page.',
            'csrf'      => new CsrfFieldView($this->csrfToken),
            'duplicate' => new SelectFieldView('duplicate', 'Le doublon, à supprimer', $this->choices, $this->duplicate),
            'keep'      => new SelectFieldView('keep', 'L\'élément à garder', $this->choices, $this->keep),
            'modal'     => new ConfirmModalView(),
        ]);
    }
}
