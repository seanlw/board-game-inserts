<?php

namespace App\Services\Bgg;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Turns the GeekList XML into entries with their print links. Only entries about a game
 * (or expansion) that have at least one link are kept; the few entries about game
 * families, forum threads or files don't map onto a collection.
 */
class GeeklistParser
{
    private const MAX_TITLE = 140;

    private const MAX_EXCERPT = 1500;

    /**
     * @return list<array{entry: array<string, mixed>, links: list<array<string, mixed>>}>
     */
    public function parse(string $body): array
    {
        $xml = Xml::load($body);
        if ($xml === null || $xml->getName() !== 'geeklist') {
            throw new BggException('BoardGameGeek sent a GeekList that is not valid XML.');
        }

        $entries = [];

        foreach ($xml->item as $item) {
            if (Xml::attr($item, 'objecttype') !== 'thing'
                || ! in_array(Xml::attr($item, 'subtype'), ['boardgame', 'boardgameexpansion'], true)) {
                continue;
            }

            $id = Xml::int(Xml::attr($item, 'id'));
            $bggId = Xml::int(Xml::attr($item, 'objectid'));
            if ($id === null || $bggId === null) {
                continue;
            }

            $body = mb_scrub((string) $item->body, 'UTF-8');
            $parsed = BbCode::parse($body);
            $links = [];
            $position = 0;
            $seen = [];

            foreach ($parsed['links'] as $link) {
                if (LinkSources::isPrintLink($link['url'])) {
                    $seen[LinkSources::dedupeKey($link['url'])] = true;
                    $links[] = $this->link($bggId, $link, $position++);
                }
            }

            $commentCount = 0;
            foreach ($item->comment as $comment) {
                $commentCount++;
                foreach (BbCode::parse((string) $comment)['links'] as $link) {
                    $key = LinkSources::dedupeKey($link['url']);
                    if (! isset($seen[$key]) && LinkSources::isPrintLink($link['url'])) {
                        $seen[$key] = true;
                        $links[] = $this->link($bggId, $link, $position++, Xml::attr($comment, 'username'));
                    }
                }
            }

            if ($links === []) {
                continue;
            }

            $objectName = Xml::attr($item, 'objectname') ?? "Game {$bggId}";
            $username = Xml::attr($item, 'username') ?? 'unknown';
            [$title, $excerpt] = $this->titleAndExcerpt($parsed['text'], $objectName);
            [$title, $designer] = $this->splitDesigner($title);

            $entries[] = [
                'entry' => [
                    'id' => $id,
                    'bgg_id' => $bggId,
                    'object_name' => Str::limit($objectName, 250),
                    'username' => Str::limit($username, 250),
                    'title' => $title,
                    'designer' => $designer,
                    'excerpt' => $excerpt,
                    'body' => $body,
                    'image_urls' => array_slice($parsed['images'], 0, 6),
                    'image_ids' => array_slice($parsed['image_ids'], 0, 6),
                    'thumbs' => (int) Xml::attr($item, 'thumbs'),
                    'comment_count' => $commentCount,
                    'posted_at' => $this->date(Xml::attr($item, 'postdate')),
                    'edited_at' => $this->date(Xml::attr($item, 'editdate')),
                ],
                'links' => $links,
            ];
        }

        return $entries;
    }

    private function link(int $bggId, array $link, int $position, ?string $commentUsername = null): array
    {
        return [
            'bgg_id' => $bggId,
            'url' => $link['url'],
            'source' => LinkSources::source($link['url']),
            'label' => $link['label'] !== null ? Str::limit($link['label'], 250) : null,
            'from_comment' => $commentUsername !== null,
            'comment_username' => $commentUsername,
            'position' => $position,
        ];
    }

    /**
     * The first line of the post is usually a name for the design ("Full tray insert for
     * 10 Minute Heist"); the rest is the description.
     *
     * @return array{0: string, 1: ?string}
     */
    private function titleAndExcerpt(string $text, string $objectName): array
    {
        $lines = $text === '' ? [] : explode("\n", $text);
        // preg with /u, not trim(): trim() works on bytes and would cut multibyte characters.
        $first = preg_replace('/^[\s\-–—:|]+|[\s\-–—:|]+$/u', '', (string) array_shift($lines)) ?? '';

        if (mb_strlen($first) < 3) {
            return [Str::limit($objectName.' print', self::MAX_TITLE), $this->excerpt($lines)];
        }

        if (mb_strlen($first) > self::MAX_TITLE) {
            // A long first paragraph is a description, not a name.
            return [Str::limit($objectName.' print', self::MAX_TITLE), $this->excerpt([$first, ...$lines])];
        }

        return [$first, $this->excerpt($lines)];
    }

    /**
     * Thingiverse's share text names the designer and date in the title, e.g. "Salem 1692
     * Game Box Insert by deemended Nov 27, 2018". Split that into the name and designer.
     *
     * @return array{0: string, 1: ?string}
     */
    private function splitDesigner(string $title): array
    {
        if (preg_match('/^(.+?)\s+by\s+(\S+)\s+(?:on\s+)?[A-Z][a-z]{2}\s+\d{1,2},\s+\d{4}$/u', $title, $m)) {
            return [$m[1], Str::limit($m[2], 250)];
        }

        return [$title, null];
    }

    private function excerpt(array $lines): ?string
    {
        $excerpt = trim(implode("\n", $lines));

        return $excerpt === '' ? null : Str::limit($excerpt, self::MAX_EXCERPT);
    }

    private function date(?string $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->utc();
        } catch (\Throwable) {
            return null;
        }
    }
}
