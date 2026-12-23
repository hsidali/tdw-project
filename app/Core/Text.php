<?php
declare(strict_types=1);

namespace App\Core;

/** Compares texts typed by people, who write the same thing in different ways. */
final class Text
{
    private const ACCENTS = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss',
    ];

    /**
     * The words of a text, in lower case, without accents or punctuation.
     *
     * @return string[]
     */
    public static function words(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', strtr(mb_strtolower($text), self::ACCENTS), -1, PREG_SPLIT_NO_EMPTY);
    }
}
