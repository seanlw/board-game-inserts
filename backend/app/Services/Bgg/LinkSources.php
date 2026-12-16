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

    /** Shops, social sites, tools and pages that get mentioned in posts but aren't designs. */
    private const IGNORED_HOSTS = [
        'amazon.com', 'amazon.co.uk', 'amazon.de', 'amazon.ca', 'amzn.to', 'amzn.com', 'a.co', 'link.amazon',
        'ebay.com', 'aliexpress.com', 'microcenter.com', 'hobbylobby.com', '3000toys.com',
        'buymeacoffee.com', 'ko-fi.com', 'patreon.com', 'kickstarter.com', 'indiegogo.com', 'gamefound.com',
        'reddit.com', 'discord.gg', 'discord.com', 'facebook.com', 'instagram.com', 'twitter.com', 'x.com',
        'flickr.com', 'imgur.com', 'ibb.co', 'photos.app.goo.gl', 'bit.ly', 'wikipedia.org',
        'help.prusa3d.com', 'prusa3d.com', 'openscad.org', 'remove.bg', 'picsvg.com', 'game-icons.net',
    ];

    /**
     * Shops and print-on-demand services: the site only lists free designs, and these
     * sell the files or printed parts.
     */
    private const PAID_HOSTS = [
        'etsy.com', 'shapeways.com', 'shpws.me', 'sculpteo.com', 'i.materialise.com', 'treatstock.com',
        'boardgamemeta.com', 'imperialterrain.com', 'meeplerealty.com', 'nextlevelboardgaming.com',
        'gozu.zone', 'storeallthebits.com', 'paquisto.com', 'meepleforge.com', 'wargaming3d.com',
        'wargamevault.com', 'gamesup.nl', 'slithytovedesign.co.uk', 'goodiebaggsgames.co.uk',
        'boardgamegeekstore.com', 'meeplesource.com', 'spielematerial.de', 'swanpanasiasleeves.com',
        'apexmagnets.com', 'walmart.com',
    ];

    /**
     * For the big 3D-print sites, the paths that are one design (or a collection of them),
     * so profiles, shop fronts, "makes" and help pages are left out. A site not listed
     * here takes any page but its home page.
     */
    private const DESIGN_PATHS = [
        'thingiverse' => ['#^/thing:\d+#', '#^/[^/]+/collections/[^/]+#'],
        'printables' => ['#^/([a-z]{2}/)?model/\d+#', '#^/prints/\d+#', '#^/@[^/]+/collections/\d+#'],
        'makerworld' => ['#^/([a-z]{2}/)?(models|collections)/\d+#'],
        'cults3d' => ['#^/:\d+#', '#^/[a-z]{2}/(?!users/)[^/]+/[^/]+/[^/]+#'],
        'thangs' => ['#^/m/\d+#', '#/3d-model/#'],
        'myminifactory' => ['#^/object/#'],
        'tinkercad' => ['#^/(things|embed)/#'],
        'youmagine' => ['#^/designs/#'],
        // CGTrader sells most models; only its free section is kept.
        'cgtrader' => ['#^/free-3d-(print-)?models/#'],
        'bgg' => ['#/(filepage|file)/#'],
        // Videos show a design off; they don't hold the files.
        'youtube' => [],
    ];

    /** Software that posts mention ("made with"), not designs for the game. */
    private const TOOL_PATHS = ['#^/prusa3d/#i', '#^/[^/]+/The-Boardgame-Insert-Toolkit#i'];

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
     * Whether a link is worth listing as a free printable design: an image, a shop selling
     * files or prints, a social page, a designer's profile, a tool or some site's home page is not.
     */
    public static function isPrintLink(string $url): bool
    {
        if (self::isImage($url)) {
            return false;
        }

        $host = self::host($url) ?? '';
        foreach ([...self::IGNORED_HOSTS, ...self::PAID_HOSTS] as $ignored) {
            if ($host === $ignored || str_ends_with($host, '.'.$ignored)) {
                return false;
            }
        }

        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH)); // thing%3A123 is thing:123
        $source = self::source($url);

        if (isset(self::DESIGN_PATHS[$source])) {
            return self::matchesAny($path, self::DESIGN_PATHS[$source]);
        }

        if ($source === 'github') {
            return ! self::matchesAny($path, self::TOOL_PATHS);
        }

        // A bare home page (secrethitler.com) is the game's or a shop's site, not a design.
        return trim($path, '/') !== '' || filled(parse_url($url, PHP_URL_QUERY));
    }

    /** @param  list<string>  $patterns */
    private static function matchesAny(string $path, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /** A key for spotting the same link written two ways (http/https, www, trailing slash). */
    public static function dedupeKey(string $url): string
    {
        $url = preg_replace('#^https?://(www\.)?#i', '', $url);

        return mb_strtolower(rtrim($url, '/'));
    }
}
