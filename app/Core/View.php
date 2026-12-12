<?php
declare(strict_types=1);

namespace App\Core;

use LogicException;

/**
 * Base class of every view. A view builds its HTML with fill(), which
 * escapes every value by default:
 *
 *     $this->fill('<h1>{{title}}</h1>{{body}}', ['title' => $title, 'body' => $childView]);
 *
 * - a string or number is escaped with htmlspecialchars;
 * - another View is inserted as the HTML it renders (it escaped its own values);
 * - an array is the concatenation of its items, each treated by the same rules.
 *
 * There is no way to insert a raw string: HTML can only come from a View.
 */
abstract class View
{
    abstract public function render(): string;

    /** Escapes a value for HTML text or an attribute in double quotes. */
    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected function fill(string $template, array $vars): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', function (array $m) use ($vars): string {
            if (!array_key_exists($m[1], $vars)) {
                throw new LogicException('Variable de vue manquante : ' . $m[1]);
            }
            return self::toHtml($vars[$m[1]]);
        }, $template);
    }

    private static function toHtml(mixed $value): string
    {
        if ($value instanceof View) {
            return $value->render();
        }
        if (is_array($value)) {
            return implode('', array_map([self::class, 'toHtml'], $value));
        }
        return self::e($value);
    }
}
