<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;
use App\Views\Components\Ui\ElementView;

/** One of the two things a holder can declare: its name, the sentence that fits it, and what to know about it. */
final class ChoiceCardView extends View
{
    /** @param string[] $points */
    public function __construct(private string $title, private string $quote, private array $points)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="col">
    <div class="step h-100">
        <h3 class="h4">{{title}}</h3>
        <p class="fw-semibold text-primary">«&nbsp;{{quote}}&nbsp;»</p>
        <ul class="mb-0">{{points}}</ul>
    </div>
</div>
HTML, [
            'title'  => $this->title,
            'quote'  => $this->quote,
            'points' => array_map(fn(string $point) => new ElementView('li', $point), $this->points),
        ]);
    }
}
