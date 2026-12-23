<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\LinkView;

final class SettingRowView extends View
{
    /** @param array{key: string, value: string, description: string} $setting */
    public function __construct(private array $setting)
    {
    }

    public function render(): string
    {
        return $this->fill(
            '<tr><td><code>{{key}}</code></td><td>{{value}}</td><td>{{description}}</td><td>{{edit}}</td></tr>',
            $this->setting + ['edit' => new LinkView(Url::to('admin', 'setting', ['key' => $this->setting['key']]), 'Modifier')]
        );
    }
}
