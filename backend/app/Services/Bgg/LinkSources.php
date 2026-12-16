<?php

namespace App\Services\Bgg;

/** Works out which site a link points to, and whether it is an image rather than a page. */
final class LinkSources
{
    /** host suffix => source key */
    private const SOURCES = [
        'thingiverse.com' => 'thingiverse',
        'printables.com' => 'printables',
        'prusaprinters.org' => 'printables',
        'makerworld.com' => 'makerworld',
        'cults3d.com' => 'cults3d',
        'myminifactory.com' => 'myminifactory',
        'thangs.com' => 'thangs',
        'boardgamegeek.com' => 'bgg',
        'shapeways.com' => 'shapeways',
        'tinkercad.com' => 'tinkercad',
        'youmagine.com' => 'youmagine',
        'cgtrader.com' => 'cgtrader',
        'github.com' => 'github',
        'youtube.com' => 'youtube',
        'youtu.be' => 'youtube',
    ];

    /** Hosts that only serve images (previews of the designs). */
    private const IMAGE_HOSTS = [
        'cdn.thingiverse.com',
        'resize.thingiverse.com',
        'thingiverse-production-new.s3.amazonaws.com',
        'media.printables.com',
        'media.prusaprinters.org',
        'makerworld.bblmw.com',
        'files.cults3d.com',
        'i.imgur.com',
        'i.ibb.co',
        'cf.geekdo-images.com',
        'cf.geekdo-static.com',
    ];

    /** Shops and pages that get mentioned in posts but aren't designs. */
    private const IGNORED_HOSTS = [
        'amazon.com', 'amazon.co.uk', 'amazon.de', 'amazon.ca', 'amzn.to', 'amzn.com', 'a.co',
        'ebay.com', 'aliexpress.com', 'microcenter.com', 'buymeacoffee.com', 'ko-fi.com',
        'kickstarter.com', 'help.prusa3d.com', 'game-icons.net', 'imgur.com', 'bit.ly',
    ];

    public static function host(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? preg_replace('/^www\./', '', mb_strtolower($host)) : null;
    }

    public static function source(string $url): string
    {
        $host = self::host($url) ?? '';

        foreach (self::SOURCES as $suffix => $source) {
            if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
                return $source;
            }
        }

        return 'other';
    }

    public static function isImage(string $url): bool
    {
        $host = self::host($url) ?? '';
        if (in_array($host, self::IMAGE_HOSTS, true)) {
            return true;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        return (bool) preg_match('/\.(jpe?g|png|gif|webp|avif)$/i', $path);
    }

    /**
     * Whether a link is worth listing as a printable file. BGG links only count when they
     * point at uploaded files, not at forum threads, users or the GeekList itself.
     */
    public static function isPrintLink(string $url): bool
    {
        if (self::isImage($url)) {
            return false;
        }

        $host = self::host($url) ?? '';
        foreach (self::IGNORED_HOSTS as $ignored) {
            if ($host === $ignored || str_ends_with($host, '.'.$ignored)) {
                return false;
            }
        }

        if (self::source($url) === 'bgg') {
            $path = (string) parse_url($url, PHP_URL_PATH);

            return (bool) preg_match('#/(filepage|file)/#i', $path);
        }

        return true;
    }

    /** A key for spotting the same link written two ways (http/https, www, trailing slash). */
    public static function dedupeKey(string $url): string
    {
        $url = preg_replace('#^https?://(www\.)?#i', '', $url);

        return mb_strtolower(rtrim($url, '/'));
    }
}
