<?php

namespace App\Services\Bgg;

/**
 * Reads the gallery photos out of one page of GeekList items from BGG's web API, where
 * each item's rendered body has a <geekimage id="…" src="…"> tag for every [imageid=N].
 */
class GeeklistPhotoParser
{
    private const MAX_PHOTOS = 6;

    /**
     * @param  array<string, mixed>  $page  the decoded JSON of /api/listitem
     * @return array<int, list<string>> photo URLs by GeekList entry id, for every item on the page
     */
    public function parse(array $page): array
    {
        $photos = [];

        foreach ($page['data'] ?? [] as $item) {
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || ! is_string($item['bodyXml'] ?? null)) {
                continue;
            }

            $photos[$id] = $this->photos(html_entity_decode($item['bodyXml'], ENT_QUOTES | ENT_HTML5));
        }

        return $photos;
    }

    /** @return list<string> */
    private function photos(string $xml): array
    {
        preg_match_all('#<geekimage\b[^>]*>#i', $xml, $tags);

        $urls = [];
        foreach ($tags[0] as $tag) {
            // Only the plain src: src2x is the same photo at double size.
            if (preg_match('#\ssrc="([^"]+)"#', $tag, $m) && $this->isBggImage($m[1])) {
                $urls[] = $m[1];
            }
        }

        return array_slice(array_values(array_unique($urls)), 0, self::MAX_PHOTOS);
    }

    private function isBggImage(string $url): bool
    {
        return str_starts_with($url, 'https://cf.geekdo-images.com/');
    }
}
