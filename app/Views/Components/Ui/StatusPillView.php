<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/** An account or intention status as a coloured pill: the word is always written, so colour is never the only cue. */
final class StatusPillView extends View
{
    private const STATUSES = [
        'active'          => ['Actif', 'pill-ok'],
        'inactive'        => ['Désactivé', 'pill-wait'],
        'suspended'       => ['Suspendu', 'pill-bad'],
        'rejected'        => ['Refusé', 'pill-bad'],
        'pending_manager' => ['En attente', 'pill-wait'],
        'pending_email'   => ['E-mail à confirmer', 'pill-wait'],
        'open'            => ['Ouverte', 'pill-ok'],
        'contacted'       => ['Contactée', 'pill-wait'],
        'closed'          => ['Clôturée', 'pill-ok'],
        'converted'       => ['Convertie', 'pill-ok'],
        'abandoned'       => ['Abandonnée', 'pill-bad'],
        'archived'        => ['Archivée', 'pill-wait'],
        'draft'           => ['Brouillon', 'pill-wait'],
        'preparation'     => ['En préparation', 'pill-wait'],
        'submitted'       => ['Soumis', 'pill-ok'],
        'evaluation'      => ['En évaluation', 'pill-ok'],
        'accepted'        => ['Accepté', 'pill-ok'],
        'refused'         => ['Refusé', 'pill-bad'],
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
