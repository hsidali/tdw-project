<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/** Administration home: the platform settings (read-only for now). */
final class AdminHomeView extends View
{
    /** @param array<int, array{key: string, value: string, description: string}> $settings */
    public function __construct(private array $settings)
    {
    }

    public function render(): string
    {
        return $this->fill('{{header}}<h2 class="h5 mb-3">Paramètres de la plateforme</h2>{{table}}', [
            'header' => new PageHeaderView('Administration'),
            'table'  => new TableView(
                ['Clé', 'Valeur', 'Description'],
                array_map(fn(array $s) => new SettingRowView($s), $this->settings),
                'Paramètres de la plateforme',
                'Aucun paramètre.',
            ),
        ]);
    }
}
