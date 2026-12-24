<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;
use DateTimeImmutable;

/** A date of the database written the French way (31/12/2026), never cut over two lines. */
final class DateView extends View
{
    public function __construct(private string $date, private string $format = 'd/m/Y')
    {
    }

    public function render(): string
    {
        return $this->fill('<span class="text-nowrap">{{date}}</span>', ['date' => (new DateTimeImmutable($this->date))->format($this->format)]);
    }
}
