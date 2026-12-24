<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/** An account, intention or project status as a coloured pill: the word is always written, so colour is
 * never the only cue. Each project state has its own colour, the same in the charts and on the line. */
final class StatusPillView extends View
{
    private const STATUSES = [
        'active'          => ['Actif', 'pill-ok'],
        'inactive'        => ['Désactivé', 'pill-wait'],
        'suspended'       => ['Suspendu', 'pill-bad'],
        'rejected'        => ['Refusé', 'pill-bad'],
        'pending_manager' => ['En attente', 'pill-wait'],
        'pending_email'   => ['E-mail à confirmer', 'pill-wait'],
        'open'            => ['Ouverte', 'tone-submitted'],
        'contacted'       => ['Contactée', 'tone-evaluation'],
        'closed'          => ['Clôturée', 'tone-draft'],
        'converted'       => ['Convertie', 'pill-ok'],
        'abandoned'       => ['Abandonnée', 'pill-bad'],
        'archived'        => ['Archivée', 'tone-draft'],
        'draft'           => ['Brouillon', 'tone-draft'],
        'preparation'     => ['En préparation', 'tone-preparation'],
        'submitted'       => ['Soumis', 'tone-submitted'],
        'evaluation'      => ['En évaluation', 'tone-evaluation'],
        'accepted'        => ['Accepté', 'tone-accepted'],
        'refused'         => ['Refusé', 'tone-refused'],
    ];

    public function __construct(private string $status)
    {
    }

    public function render(): string
    {
        [$label, $class] = self::STATUSES[$this->status] ?? [$this->status, 'pill-wait'];
        return $this->fill('<span class="status-pill {{class}}">{{label}}</span>', ['class' => $class, 'label' => $label]);
    }
}
