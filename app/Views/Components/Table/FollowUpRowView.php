<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\StatusPillView;
use DateTimeImmutable;

/** One project that needs follow-up, with the reasons in words. */
final class FollowUpRowView extends View
{
    /** @param array<string, mixed> $project one row of Project::needingFollowUp() */
    public function __construct(private array $project, private int $quietDays, private int $pendingMonths)
    {
    }

    public function render(): string
    {
        $p = $this->project;
        $reasons = [
            'quiet'    => "Aucune mise à jour depuis plus de {$this->quietDays} jours",
            'deadline' => 'Date limite de l\'appel dépassée (' . (new DateTimeImmutable((string) $p['deadline']))->format('d/m/Y') . ') sans soumission',
            'decision' => "Sans décision depuis plus de {$this->pendingMonths} mois",
        ];
        $items = [];
        foreach ($p['reasons'] as $code) {
            $items[] = new FollowUpReasonView($reasons[$code]);
        }
        return $this->fill(<<<'HTML'
<tr>
    <td><strong>{{title}}</strong></td>
    <td>{{holder}}</td>
    <td>{{state}}</td>
    <td><ul class="list-unstyled mb-0">{{reasons}}</ul></td>
    <td><a class="btn btn-outline-primary btn-sm" href="{{url}}">Ouvrir</a></td>
</tr>
HTML, [
            'title'   => $p['title'],
            'holder'  => $p['holder_name'],
            'state'   => new StatusPillView($p['status']),
            'reasons' => $items,
            'url'     => Url::to('project', 'show', ['id' => $p['id']]),
        ]);
    }
}
