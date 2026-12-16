<?php

namespace App\Services\Bgg;

/**
 * Reads /xmlapi2/collection?stats=1&version=1. Games the user has only rated or commented
 * on (no status flag set) are left out, and several copies of one game are merged.
 *
 * When the user has set an edition (BGG "version") on a copy, BGG gives that edition's
 * name, year and art in place of the game's own. Those belong to this user's copy, not
 * to the shared game row, so they go into the item's version instead.
 */
class CollectionParser
{
    private const FLAGS = [
        'own' => 'own',
        'prevowned' => 'prev_owned',
        'wanttoplay' => 'want_to_play',
        'wanttobuy' => 'want_to_buy',
        'wishlist' => 'wishlist',
        'preordered' => 'preordered',
        'fortrade' => 'for_trade',
    ];

    /**
     * @return array<int, array{game: array<string, mixed>, item: array<string, mixed>}>
     */
    public function parse(string $body, string $type): array
    {
        $xml = Xml::load($body);
        if ($xml === null) {
            throw new BggException('BoardGameGeek sent a collection that is not valid XML.');
        }

        $items = [];

        foreach ($xml->item as $node) {
            $id = Xml::int(Xml::attr($node, 'objectid'));
            if ($id === null) {
                continue;
            }

            $flags = [];
            foreach (self::FLAGS as $attr => $column) {
                $flags[$column] = Xml::attr($node->status, $attr) === '1';
            }

            if (! in_array(true, $flags, true)) {
                continue;
            }

            $stats = $node->stats;
            $rating = $stats?->rating;

            $item = [
                ...$flags,
                'user_rating' => Xml::float(Xml::attr($rating, 'value')),
                'num_plays' => (int) Xml::text($node->numplays),
                'bgg_modified_at' => $this->timestamp(Xml::attr($node->status, 'lastmodified')),
            ];

            $version = $this->version($node);

            if (isset($items[$id])) {
                // A second copy of the same game: keep every flag that is set on either,
                // and the latest change (a copy just bought counts as just added).
                foreach ($item as $key => $value) {
                    $existing = $items[$id]['item'][$key];
                    $items[$id]['item'][$key] = is_bool($value) ? ($existing || $value) : max($existing, $value);
                }

                // Prefer the edition of a copy the user owns.
                $current = $items[$id]['item']['version'];
                if ($version !== null && ($current === null || ($flags['own'] && ! $items[$id]['owned_version']))) {
                    $items[$id]['item']['version'] = $version;
                    $items[$id]['owned_version'] = $flags['own'];
                }

                continue;
            }

            $items[$id] = [
                'game' => [
                    'bgg_id' => $id,
                    'name' => ($version ? Xml::attr($node->version->item->canonicalname, 'value') : null)
                        ?? Xml::text($node->name) ?? "Game {$id}",
                    'type' => $type,
                    // With an edition set these are the edition's; the thing details fill in the game's own.
                    'year_published' => $version ? null : Xml::int(Xml::text($node->yearpublished)),
                    'image_url' => $version ? null : Xml::text($node->image),
                    'thumbnail_url' => $version ? null : Xml::text($node->thumbnail),
                    'min_players' => Xml::int(Xml::attr($stats, 'minplayers')),
                    'max_players' => Xml::int(Xml::attr($stats, 'maxplayers')),
                    'playing_time' => Xml::int(Xml::attr($stats, 'playingtime')),
                    'rating' => Xml::float(Xml::attr($rating?->average, 'value')),
                    'rank' => $this->rank($rating?->ranks),
                ],
                'item' => [...$item, 'version' => $version],
                'owned_version' => $version !== null && $flags['own'],
            ];
        }

        return array_map(fn (array $row) => ['game' => $row['game'], 'item' => $row['item']], $items);
    }

    /**
     * The edition set on this copy, or null.
     *
     * @return array{id: int, title: string|null, name: string|null, year: int|null, publisher: string|null, language: string|null, imageUrl: string|null, thumbnailUrl: string|null, box: array{width: float, length: float, depth: float}|null}|null
     */
    private function version(\SimpleXMLElement $node): ?array
    {
        $version = $node->version->item ?? null;
        $id = Xml::int(Xml::attr($version, 'id'));
        if ($version === null || $id === null) {
            return null;
        }

        $link = function (string $type) use ($version): ?string {
            foreach ($version->link as $link) {
                if (Xml::attr($link, 'type') === $type) {
                    return Xml::attr($link, 'value');
                }
            }

            return null;
        };

        $size = fn (string $field) => Xml::float(Xml::attr($version->{$field}, 'value')) ?? 0.0;
        [$width, $length, $depth] = [$size('width'), $size('length'), $size('depth')];

        return [
            'id' => $id,
            // The game's name as BGG shows it for this edition, e.g. "Mission: Red Planet (Second Edition)".
            'title' => Xml::text($node->name),
            // The edition itself, e.g. "English edition".
            'name' => Xml::attr($version->name, 'value'),
            'year' => Xml::int(Xml::attr($version->yearpublished, 'value')) ?: null,
            'publisher' => $link('boardgamepublisher'),
            'language' => $link('language'),
            'imageUrl' => Xml::text($version->image),
            'thumbnailUrl' => Xml::text($version->thumbnail),
            // Box size in inches, as BGG stores it; useful for checking an insert fits.
            'box' => $width > 0 && $length > 0 && $depth > 0
                ? ['width' => $width, 'length' => $length, 'depth' => $depth]
                : null,
        ];
    }

    /** "2024-03-02 18:04:11" as stored by BGG; null when missing or malformed. */
    private function timestamp(?string $value): ?string
    {
        return $value !== null && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) ? $value : null;
    }

    private function rank(?\SimpleXMLElement $ranks): ?int
    {
        if ($ranks === null || ! isset($ranks->rank)) {
            return null;
        }

        foreach ($ranks->rank as $rank) {
            if (Xml::attr($rank, 'type') === 'subtype') {
                return Xml::int(Xml::attr($rank, 'value'));
            }
        }

        return null;
    }
}
