<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Form\TextareaFieldView;

/** The form that declares an intention: a title and an idea, the rest is optional. */
final class IntentionFormView extends View
{
    private const SCOPES = ['national' => 'National', 'international' => 'International'];

    /**
     * @param array<string, string>     $typed    What the holder typed, to show again.
     * @param array<string, string>     $errors   Error messages by field name.
     * @param array<int, string>        $types    id => label
     * @param array<int, string>        $programs id => label
     * @param array<int, array{program_id: int, label: string}> $calls by call id
     */
    public function __construct(
        private string $csrfToken,
        private array $typed,
        private array $errors,
        private array $types,
        private array $programs,
        private array $calls,
    ) {
    }

    public function render(): string
    {
        $t = $this->typed;
        $e = $this->errors;
        return $this->fill(<<<'HTML'
<h1 class="page-title">Déclarer une intention</h1>
<p class="text-body-secondary">Une intention est une idée : seuls le titre et la description sont demandés.</p>
<form method="post" action="{{action}}" novalidate>
    {{csrf}}
    {{title}}
    {{idea}}
    {{scope}}
    {{type}}
    {{program}}
    {{call}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a class="btn btn-outline-secondary" href="{{cancel}}">Annuler</a>
    </div>
</form>
HTML, [
            'action'  => Url::to('intention', 'new'),
            'cancel'  => Url::to('intention', 'index'),
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'title'   => new FormFieldView('title', 'Titre', value: $t['title'] ?? '', error: $e['title'] ?? null, attributes: ['required' => true, 'maxlength' => 255]),
            'idea'    => new TextareaFieldView('idea', 'Votre idée en quelques lignes', $t['idea'] ?? '', $e['idea'] ?? null, true),
            'scope'   => new SelectFieldView('scope', 'Portée (facultatif)', self::SCOPES, $t['scope'] ?? null, $e['scope'] ?? null, false),
            'type'    => new SelectFieldView('project_type_id', 'Type (facultatif)', $this->types, $t['project_type_id'] ?? null, $e['project_type_id'] ?? null, false),
            'program' => new SelectFieldView('program_id', 'Programme de financement (facultatif)', $this->programs, $t['program_id'] ?? null, $e['program_id'] ?? null, false),
            'call'    => new SelectFieldView(
                'call_id', 'Appel (facultatif)',
                array_map(fn(array $c) => $c['label'], $this->calls),
                $t['call_id'] ?? null, $e['call_id'] ?? null, false,
                array_map(fn(array $c) => ['data-program' => $c['program_id']], $this->calls),
            ),
        ]);
    }
}
