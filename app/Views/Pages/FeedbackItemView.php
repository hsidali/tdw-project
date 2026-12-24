<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Models\EvaluationFeedback;

/** One evaluator comment or recommendation. */
final class FeedbackItemView extends View
{
    /** @param array<string, mixed> $feedback a row of EvaluationFeedback::forProject() */
    public function __construct(private array $feedback)
    {
    }

    public function render(): string
    {
        $f = $this->feedback;
        return $this->fill('<li class="mb-2"><strong>{{kind}}</strong> du {{date}}<div class="small text-body-secondary">Enregistré par {{author}}</div><div>{{body}}</div></li>', [
            'kind' => EvaluationFeedback::KINDS[$f['kind']], 'date' => new DateView($f['received_on']), 'author' => $f['author'], 'body' => $f['body'],
        ]);
    }
}
