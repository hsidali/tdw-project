<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** The note a manager left on a help request. */
final class HelpNoteView extends View
{
    public function __construct(private string $note)
    {
    }

    public function render(): string
    {
        return $this->fill('<br><span class="small">Réponse : {{note}}</span>', ['note' => $this->note]);
    }
}
