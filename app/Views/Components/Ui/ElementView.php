<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/**
 * One plain HTML element (paragraph, list, list item, term, definition) around
 * a content: a string (escaped), a View, or an array of those. For the small
 * pieces that only need a tag and a class, so nested HTML still comes from a View.
 */
final class ElementView extends View
{
    private const TAGS = ['div', 'h2', 'p', 'ul', 'li', 'dt', 'dd', 'span'];

    /** @param string|View|array<int, string|View> $content */
    public function __construct(private string $tag, private string|View|array $content, private string $class = '')
    {
        if (!in_array($tag, self::TAGS, true)) {
            throw new \LogicException("Balise non prévue : $tag");
        }
    }

    public function render(): string
    {
        return '<' . $this->tag . ($this->class === '' ? '' : ' class="' . self::e($this->class) . '"') . '>'
            . $this->fill('{{content}}', ['content' => $this->content]) . '</' . $this->tag . '>';
    }
}
