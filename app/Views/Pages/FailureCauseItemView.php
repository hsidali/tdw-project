<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** One failure cause recorded on a project. */
final class FailureCauseItemView extends View
{
    private const CONTEXTS = ['refusal' => 'Cause du refus', 'non_submission' => 'Cause de non-soumission'];

    /** @param array<string, mixed> $cause a row of FailureCause::forProject() */
    public function __construct(private array $cause)
    {
    }

    public function render(): string
    {
        $c = $this->cause;
        return $this->fill('<li><strong>{{context}} :</strong> {{label}}{{primary}}{{other}}</li>', [
            'context' => self::CONTEXTS[$c['context']],
            'label'   => $c['label'],
            'primary' => $c['is_primary'] ? ' (principale)' : '',
            'other'   => $c['other_text'] === null ? '' : ' — ' . $c['other_text'],
        ]);
    }
}
