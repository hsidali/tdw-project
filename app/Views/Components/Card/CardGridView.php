<?php
declare(strict_types=1);

namespace App\Views\Components\Card;

use App\Core\View;

/** A responsive grid of cards: one column on a phone, two on a tablet, three on a desktop. */
final class CardGridView extends View
{
    /** @param View[] $cards each renders one <article class="card"> */
    public function __construct(private array $cards)
    {
    }

    public function render(): string
    {
        return $this->fill('<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">{{cards}}</div>', [
            'cards' => array_map(fn(View $card) => new GridCellView($card), $this->cards),
        ]);
    }
}
