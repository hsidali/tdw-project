<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

final class AdminHomeView extends View
{
    /** @param array<int, array{key: string, value: string, description: string}> $settings */
    public function __construct(private array $settings)
    {
    }

    public function render(): string
    {
        $rows = array_map(fn(array $s) => new SettingRowView($s), $this->settings);

        return $this->fill(<<<'HTML'
<section>
    <h1>Administration</h1>
    <h2>Paramètres de la plateforme</h2>
    <table class="table">
        <thead><tr><th>Clé</th><th>Valeur</th><th>Description</th></tr></thead>
        <tbody>{{rows}}</tbody>
    </table>
</section>
HTML, ['rows' => $rows]);
    }
}
