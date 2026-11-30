<?php

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

class RichText
{
    public static function purify(string $html): string
    {
        return (string) Purifier::clean($html, 'ckeditor');
    }

    public static function looksLikeHtml(string $value): bool
    {
        return preg_match('/<\/?[a-z][a-z0-9]*\b[^<>]*>/i', $value) === 1;
    }

    public static function purifyIfHtml(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return self::looksLikeHtml($value) ? self::purify($value) : $value;
    }

    public static function normalizeForStorage(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (self::looksLikeHtml($value)) {
            return self::purifyOrNull($value);
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    public static function purifyOrNull(?string $html): ?string
    {
        if ($html === null || self::isBlank($html)) {
            return null;
        }

        return self::purify($html);
    }

    public static function isBlank(string $html): bool
    {
        $text = html_entity_decode(strip_tags(self::purify($html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        return trim($text) === '';
    }
}
