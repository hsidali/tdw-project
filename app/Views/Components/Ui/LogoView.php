<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\Url;
use App\Core\View;

/**
 * The logo of an institution or a partner; nothing when it has none. The name
 * is always written next to it, so the image itself has an empty alt.
 */
final class LogoView extends View
{
    /** @param string|null $file the stored file name; its start is in the address, so a new logo is not hidden by the browser's cache */
    public function __construct(private string $kind, private int $id, private ?string $file)
    {
    }

    public function render(): string
    {
        if ($this->file === null) {
            return '';
        }
        return $this->fill('<img class="logo" src="{{src}}" alt="">', [
            'src' => Url::to('logo', 'show', ['kind' => $this->kind, 'id' => $this->id, 'v' => substr($this->file, 0, 8)]),
        ]);
    }
}
