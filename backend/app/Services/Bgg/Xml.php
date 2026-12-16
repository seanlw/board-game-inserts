<?php

namespace App\Services\Bgg;

use SimpleXMLElement;

final class Xml
{
    /** Parses XML without letting it load external entities; null when it isn't XML. */
    public static function load(string $body): ?SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);

            return $xml === false ? null : $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public static function attr(?SimpleXMLElement $node, string $name): ?string
    {
        if ($node === null) {
            return null;
        }

        $value = $node[$name] ?? null;

        return $value === null ? null : (string) $value;
    }

    public static function int(?string $value): ?int
    {
        return $value !== null && is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    public static function float(?string $value): ?float
    {
        return $value !== null && is_numeric($value) && (float) $value > 0 ? round((float) $value, 2) : null;
    }

    public static function text(?SimpleXMLElement $node): ?string
    {
        if ($node === null) {
            return null;
        }

        $text = trim((string) $node);

        return $text === '' ? null : $text;
    }
}
