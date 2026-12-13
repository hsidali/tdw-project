<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** One reason a project needs follow-up, as a list item. */
final class FollowUpReasonView extends View
{
    public function __construct(private string $reason)
    {
    }

    public function render(): string
    {
        return $this->fill('<li>{{reason}}</li>', ['reason' => $this->reason]);
    }
}
