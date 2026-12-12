<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;
use DateTimeImmutable;

/** One row of the open calls table. */
final class OpenCallRowView extends View
{
    /** @param array<string, mixed> $call one row of Call::openOn() */
    public function __construct(private array $call)
    {
    }

    public function render(): string
    {
        $deadline = $this->call['deadline'] === null
            ? 'Sans date limite'
            : (new DateTimeImmutable($this->call['deadline']))->format('d/m/Y');

        $program = $this->call['program_name'];
        if ($this->call['program_acronym'] !== '') {
            $program .= ' (' . $this->call['program_acronym'] . ')';
        }

        return $this->fill(
            '<tr><td>{{title}}</td><td>{{program}}</td><td class="text-nowrap">{{deadline}}</td></tr>',
            ['title' => $this->call['title'], 'program' => $program, 'deadline' => $deadline]
        );
    }
}
