<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/** The title of a page, with an optional introduction line under it. */
final class PageHeaderView extends View
{
    public function __construct(
        private string $title,
        private ?string $intro = null,
    ) {
    }

    public function render(): string
    {
        $template = '<header class="page-header"><h1>{{title}}</h1>';
        if ($this->intro !== null && $this->intro !== '') {
            $template .= '<p class="lead-text">{{intro}}</p>';
        }
        $template .= '</header>';
        return $this->fill($template, ['title' => $this->title, 'intro' => $this->intro]);
    }
}
