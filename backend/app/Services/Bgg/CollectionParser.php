<?php

namespace App\Services\Bgg;

/**
 * Reads /xmlapi2/collection?stats=1. Games the user has only rated or commented on (no
 * status flag set) are left out, and several copies of one game are merged.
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

            if (isset($items[$id])) {
                // A second copy of the same game: keep every flag that is set on either,
                // and the latest change (a copy just bought counts as just added).
                foreach ($item as $key => $value) {
                    $existing = $items[$id]['item'][$key];
                    $items[$id]['item'][$key] = is_bool($value) ? ($existing || $value) : max($existing, $value);
                }

                continue;
            }

            $items[$id] = [
                'game' => [
                    'bgg_id' => $id,
                    'name' => Xml::text($node->name) ?? "Game {$id}",
                    'type' => $type,
                    'year_published' => Xml::int(Xml::text($node->yearpublished)),
                    'image_url' => Xml::text($node->image),
                    'thumbnail_url' => Xml::text($node->thumbnail),
                    'min_players' => Xml::int(Xml::attr($stats, 'minplayers')),
                    'max_players' => Xml::int(Xml::attr($stats, 'maxplayers')),
                    'playing_time' => Xml::int(Xml::attr($stats, 'playingtime')),
                    'rating' => Xml::float(Xml::attr($rating?->average, 'value')),
                    'rank' => $this->rank($rating?->ranks),
                ],
                'item' => $item,
            ];
        }

        return $items;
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
