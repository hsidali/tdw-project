<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\EmptyStateView;
use App\Views\Components\Ui\StatusPillView;

/** What is known of a project's outcome: the funder's decision, the failure causes and the evaluator feedback, each with an empty state. */
final class ProjectOutcomeView extends View
{
    /**
     * @param array<string, mixed>             $project
     * @param array<int, array<string, mixed>> $feedback Rows of EvaluationFeedback::forProject().
     * @param array<int, array<string, mixed>> $causes   Rows of FailureCause::forProject().
     */
    public function __construct(private array $project, private array $feedback, private array $causes)
    {
    }

    public function render(): string
    {
        $decided = in_array($this->project['status'], ['accepted', 'refused'], true);
        return $this->fill(<<<'HTML'
<h2 class="h5 mt-5">Décision</h2>
{{decision}}
<h2 class="h5 mt-5">Causes d'échec</h2>
{{causes}}
<h2 class="h5 mt-5">Retours d'évaluateurs</h2>
{{feedback}}
HTML, [
            'decision' => $decided
                ? new ElementView('p', [new StatusPillView($this->project['status']), $this->project['decision_date'] === null ? [] : [' le ', new DateView($this->project['decision_date'])]])
                : new EmptyStateView('Aucune décision pour le moment.'),
            'causes'   => $this->causes === [] ? new EmptyStateView('Aucune cause d\'échec enregistrée.')
                : new ElementView('ul', array_map(fn(array $c) => new FailureCauseItemView($c), $this->causes), 'list-unstyled'),
            'feedback' => $this->feedback === [] ? new EmptyStateView('Aucun retour d\'évaluateur enregistré.')
                : new ElementView('ul', array_map(fn(array $f) => new FeedbackItemView($f), $this->feedback), 'list-unstyled'),
        ]);
    }
}
