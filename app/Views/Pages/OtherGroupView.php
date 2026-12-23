<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Table\DataTableView;
use App\Views\Components\Ui\LinkView;

/** Under the form of a new reference record: the choice of an existing one instead, and the records of the group. */
final class OtherGroupView extends View
{
    /**
     * @param array{entries: array<int, array<string, mixed>>} $group from OtherEntries::group()
     * @param array<int, string> $targets the existing records, id => label
     */
    public function __construct(private string $csrfToken, private string $action, private array $group, private string $where, private array $targets, private ?string $error)
    {
    }

    /** The pop-up of both ways to deal with a group: the page itself is in RecordFormView. */
    public static function confirm(string $question): string
    {
        return $question . ' Le texte saisi par les porteurs sera remplacé, et ne pourra pas être rétabli depuis cette page.';
    }

    public function render(): string
    {
        $link = $this->targets === [] ? '' : <<<'HTML'
<form method="post" action="{{action}}" class="card card-body my-4" data-confirm="{{confirm}}" novalidate>
    <h2 class="h5">Ou rattacher à un élément qui existe déjà</h2>
    {{csrf}}{{targets}}
    <div><button type="submit" class="btn btn-outline-primary">Rattacher</button></div>
</form>
HTML;
        return $this->fill($link . '<h2 class="h5 mt-4">Dossiers concernés</h2>{{records}}', [
            'action'  => $this->action,
            'confirm' => self::confirm('Rattacher ces dossiers à cet élément ?'),
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'targets' => new SelectFieldView('target', 'Élément', $this->targets, null, $this->error),
            'records' => new DataTableView([
                'Dossier' => fn(array $e) => new LinkView(Url::to($e['type'], 'show', ['id' => $e['id']]), $e['title']),
                'Établissement' => fn(array $e) => $e['institution'],
                $this->where => fn(array $e) => $e['where'],
                'Texte saisi' => fn(array $e) => $e['text'],
            ], $this->group['entries'], 'Dossiers concernés', 'Aucun dossier.'),
        ]);
    }
}
