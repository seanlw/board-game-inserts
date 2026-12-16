<?php

namespace App\Services\Bgg;

/** Reads /xmlapi2/thing?stats=1 into rows for the games table. */
class ThingParser
{
    /**
     * @return array<int, array<string, mixed>> keyed by BGG id
     */
    public function parse(string $body): array
    {
        $xml = Xml::load($body);
        if ($xml === null) {
            throw new BggException('BoardGameGeek sent game details that are not valid XML.');
        }

        $games = [];

        foreach ($xml->item as $node) {
            $id = Xml::int(Xml::attr($node, 'id'));
            if ($id === null) {
                continue;
            }

            $type = Xml::attr($node, 'type') === 'boardgameexpansion' ? 'boardgameexpansion' : 'boardgame';
            $ratings = $node->statistics?->ratings;

            $games[$id] = [
                'bgg_id' => $id,
                'name' => $this->primaryName($node) ?? "Game {$id}",
                'type' => $type,
                'year_published' => Xml::int(Xml::attr($node->yearpublished, 'value')),
                'image_url' => Xml::text($node->image),
                'thumbnail_url' => Xml::text($node->thumbnail),
                'min_players' => Xml::int(Xml::attr($node->minplayers, 'value')),
                'max_players' => Xml::int(Xml::attr($node->maxplayers, 'value')),
                'playing_time' => Xml::int(Xml::attr($node->playingtime, 'value')),
                'weight' => Xml::float(Xml::attr($ratings?->averageweight, 'value')),
                'rating' => Xml::float(Xml::attr($ratings?->average, 'value')),
                'rank' => $this->rank($ratings?->ranks),
                'base_game_ids' => $type === 'boardgameexpansion' ? $this->baseGameIds($node) : null,
            ];
        }

        return $games;
    }

    private function primaryName(\SimpleXMLElement $node): ?string
    {
        foreach ($node->name as $name) {
            if (Xml::attr($name, 'type') === 'primary') {
                return Xml::attr($name, 'value');
            }
        }

        return null;
    }

    /** An expansion's inbound "boardgameexpansion" links point at the games it expands. */
    private function baseGameIds(\SimpleXMLElement $node): array
    {
        $ids = [];

        foreach ($node->link as $link) {
            if (Xml::attr($link, 'type') === 'boardgameexpansion' && Xml::attr($link, 'inbound') === 'true') {
                $id = Xml::int(Xml::attr($link, 'id'));
                if ($id !== null) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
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
