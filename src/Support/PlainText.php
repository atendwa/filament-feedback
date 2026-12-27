<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

final class PlainText
{
    private const array MARKDOWN = ['\\', '`', '*', '_', '[', ']', '(', ')', '#', '+', '-', '.', '!', '|', '~'];

    public static function forMail(string $text): HtmlString
    {
        $entities = array_map(fn (string $sign): string => '&#' . ord($sign) . ';', self::MARKDOWN);
        $signs = array_combine(self::MARKDOWN, $entities);

        return new HtmlString(strtr(self::escape($text), ['&#039;' => '&#039;', ...$signs]));
    }

    public static function escape(string $text): string
    {
        return e(Str::squish($text));
    }
}
