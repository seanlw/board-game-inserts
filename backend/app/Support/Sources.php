<?php

namespace App\Support;

final class Sources
{
    /** Display order: the big model sites first, "other" last. */
    public const ORDER = [
        'thingiverse', 'printables', 'makerworld', 'cults3d', 'myminifactory', 'thangs',
        'bgg', 'tinkercad', 'youmagine', 'cgtrader', 'shapeways', 'github', 'youtube', 'other',
    ];

    /** @param list<string> $sources */
    public static function sort(array $sources): array
    {
        usort($sources, fn ($a, $b) => self::rank($a) <=> self::rank($b));

        return array_values($sources);
    }

    private static function rank(string $source): int
    {
        $index = array_search($source, self::ORDER, true);

        return $index === false ? count(self::ORDER) : $index;
    }
}
