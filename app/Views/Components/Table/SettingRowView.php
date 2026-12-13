<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

final class SettingRowView extends View
{
    /** @param array{key: string, value: string, description: string} $setting */
    public function __construct(private array $setting)
    {
    }

    public function render(): string
    {
        return $this->fill(
            '<tr><td><code>{{key}}</code></td><td>{{value}}</td><td>{{description}}</td></tr>',
            $this->setting
        );
    }
}
