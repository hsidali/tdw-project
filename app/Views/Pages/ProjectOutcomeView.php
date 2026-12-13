<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** What is known of a project's outcome: its failure causes and the evaluator feedback received. Empty when there is none. */
final class ProjectOutcomeView extends View
{
    /**
     * @param array<int, array<string, mixed>> $feedback Rows of EvaluationFeedback::forProject().
     * @param array<int, array<string, mixed>> $causes   Rows of FailureCause::forProject().
     */
    public function __construct(private array $feedback, private array $causes)
    {
    }

    public function render(): string
    {
        if ($this->causes === [] && $this->feedback === []) {
            return '';
        }
        return $this->fill('<h2 class="h5 mt-4">Issue du projet</h2><ul class="list-unstyled">{{causes}}</ul><ul class="list-unstyled">{{feedback}}</ul>', [
            'causes'   => array_map(fn(array $c) => new FailureCauseItemView($c), $this->causes),
            'feedback' => array_map(fn(array $f) => new FeedbackItemView($f), $this->feedback),
        ]);
    }
}
