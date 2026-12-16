<?php

namespace App\Services\Bgg;

/**
 * Pulls links, preview images and readable text out of a BGG post written in BBCode.
 */
final class BbCode
{
    private const BARE_URL = '#https?://[^\s\[\]<>"\']+#i';

    /**
     * @return array{links: list<array{url: string, label: ?string}>, images: list<string>, image_ids: list<int>, text: string}
     */
    public static function parse(string $body): array
    {
        $body = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $links = [];
        $images = [];
        $text = $body;

        // [img]url[/img] are previews of the design.
        $text = preg_replace_callback('#\[img\](.*?)\[/img\]#is', function ($m) use (&$images) {
            if ($url = self::cleanUrl($m[1])) {
                $images[] = $url;
            }

            return ' ';
        }, $text);

        // BGG gallery images: the XML API only gives their ids, so keep those for later.
        $imageIds = [];
        $text = preg_replace_callback('#\[imageid=(\d+)[^\]]*\]#i', function ($m) use (&$imageIds) {
            $imageIds[] = (int) $m[1];

            return ' ';
        }, $text);

        // [url=link]label[/url]
        $text = preg_replace_callback('#\[url=([^\]]+)\](.*?)\[/url\]#is', function ($m) use (&$links) {
            $label = self::plain($m[2]);
            $url = self::cleanUrl($m[1]);
            $useLabel = $url !== null && self::isUsefulLabel($label, $url);
            if ($url !== null) {
                $links[] = ['url' => $url, 'label' => $useLabel ? $label : null];
            }

            // A label shown on the link's own button would only repeat in the description.
            return $useLabel || $label === '' || self::looksLikeUrl($label) ? ' ' : $label;
        }, $text);

        // [url]link[/url]
        $text = preg_replace_callback('#\[url\](.*?)\[/url\]#is', function ($m) use (&$links) {
            if ($url = self::cleanUrl($m[1])) {
                $links[] = ['url' => $url, 'label' => null];
            }

            return ' ';
        }, $text);

        // Bare links pasted into the text.
        $text = preg_replace_callback(self::BARE_URL, function ($m) use (&$links) {
            if ($url = self::cleanUrl($m[0])) {
                $links[] = ['url' => $url, 'label' => null];
            }

            return ' ';
        }, $text);

        // Links to images (e.g. a bare cdn.thingiverse.com URL) are previews too.
        $pageLinks = [];
        foreach ($links as $link) {
            if (LinkSources::isImage($link['url'])) {
                $images[] = $link['url'];
            } else {
                $pageLinks[] = $link;
            }
        }

        return [
            'links' => self::uniqueLinks($pageLinks),
            'images' => array_values(array_unique($images)),
            'image_ids' => array_values(array_unique($imageIds)),
            'text' => self::plain($text),
        ];
    }

    /** BBCode markup removed, quotes and blank runs collapsed, one line per paragraph. */
    public static function plain(string $text): string
    {
        $text = preg_replace('#\[thing=\d+\](.*?)\[/thing\]#is', '$1', $text);
        $text = preg_replace('#\[user=([^\]]+)\]\s*\[/user\]#i', '$1', $text);
        $text = preg_replace('#\[/?[a-z]+(=[^\]]*)?\]#i', '', $text);
        $text = str_replace("\r", '', $text);

        $lines = array_map(fn ($line) => trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line)), explode("\n", $text));

        return trim(preg_replace("/\n{2,}/", "\n", implode("\n", array_filter($lines, fn ($l) => $l !== ''))));
    }

    private static function cleanUrl(string $url): ?string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\"'");
        $url = rtrim($url, '.,;:!?)\'"*');

        if (! preg_match('#^https?://#i', $url) && preg_match('#^(www\.)?[a-z0-9-]+\.[a-z]{2,}/#i', $url)) {
            $url = 'https://'.$url;
        }

        // Only web links: these end up as hrefs, so javascript: and friends must never pass.
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)
            || ! filter_var($url, FILTER_VALIDATE_URL)
            || LinkSources::host($url) === null) {
            return null;
        }

        return $url;
    }

    private static function looksLikeUrl(string $text): bool
    {
        return (bool) preg_match('#^(https?://|www\.)#i', $text);
    }

    private static function isUsefulLabel(string $label, string $url): bool
    {
        return $label !== '' && ! self::looksLikeUrl($label) && mb_strlen($label) <= 200
            && LinkSources::dedupeKey($label) !== LinkSources::dedupeKey($url);
    }

    /** @param list<array{url: string, label: ?string}> $links */
    private static function uniqueLinks(array $links): array
    {
        $unique = [];

        foreach ($links as $link) {
            $key = LinkSources::dedupeKey($link['url']);
            // Keep the first spelling, but take a label from a later copy if it has one.
            if (! isset($unique[$key])) {
                $unique[$key] = $link;
            } elseif ($unique[$key]['label'] === null && $link['label'] !== null) {
                $unique[$key]['label'] = $link['label'];
            }
        }

        return array_values($unique);
    }
}
