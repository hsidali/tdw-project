<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;

/** One numbered step: how the platform works (home page), or the states of a project ("how it works" page). */
final class StepView extends View
{
    public function __construct(private string $number, private string $title, private string $text)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<li class="col">
    <div class="step h-100">
        <span class="step-number" aria-hidden="true">{{number}}</span>
        <h3 class="h5">{{title}}</h3>
        <p class="mb-0 text-body-secondary">{{text}}</p>
    </div>
</li>
HTML, ['number' => $this->number, 'title' => $this->title, 'text' => $this->text]);
    }
}
