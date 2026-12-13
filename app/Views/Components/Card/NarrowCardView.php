<?php
declare(strict_types=1);

namespace App\Views\Components\Card;

use App\Core\View;

/** A centred card, narrow on large screens and full width on a phone: for short forms (login, profile). */
final class NarrowCardView extends View
{
    public function __construct(private View $content)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="row justify-content-center">
    <div class="col-sm-10 col-md-8 col-lg-6 col-xl-5">
        <section class="card form-card">
            <div class="card-body">{{content}}</div>
        </section>
    </div>
</div>
HTML, ['content' => $this->content]);
    }
}
