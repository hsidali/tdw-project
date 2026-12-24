<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;

/** One numbered stop of a line (<ol class="route">): how the platform works (home page), or the states of a project ("how it works" page). */
final class StepView extends View
{
    public function __construct(private string $number, private string $title, private string $text, private string $tone = '')
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<li class="route-stop {{tone}}">
    <span class="route-dot" aria-hidden="true">{{number}}</span>
    <h3 class="h5">{{title}}</h3>
    <p class="mb-0">{{text}}</p>
</li>
HTML, ['number' => $this->number, 'title' => $this->title, 'text' => $this->text, 'tone' => $this->tone]);
    }
}
