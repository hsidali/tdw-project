<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;

/** One question of the FAQ, an item of Bootstrap's accordion (the local bootstrap.bundle.js opens and closes it). */
final class FaqItemView extends View
{
    public function __construct(
        private string $id,
        private string $question,
        private string $answer,
        private bool $open = false,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="accordion-item">
    <h3 class="accordion-header">
        <button class="{{buttonClass}}" type="button" data-bs-toggle="collapse" data-bs-target="#{{id}}" aria-expanded="{{expanded}}" aria-controls="{{id}}">{{question}}</button>
    </h3>
    <div id="{{id}}" class="{{panelClass}}" data-bs-parent="#faq">
        <div class="accordion-body">{{answer}}</div>
    </div>
</div>
HTML, [
            'id'          => $this->id,
            'question'    => $this->question,
            'answer'      => $this->answer,
            'buttonClass' => $this->open ? 'accordion-button' : 'accordion-button collapsed',
            'panelClass'  => $this->open ? 'accordion-collapse collapse show' : 'accordion-collapse collapse',
            'expanded'    => $this->open ? 'true' : 'false',
        ]);
    }
}
