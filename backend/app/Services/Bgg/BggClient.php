<?php

namespace App\Services\Bgg;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

/**
 * Talks to the BoardGameGeek XML APIs. Every request goes through one shared throttle
 * (a cache lock plus the time of the last request), so the web process and both queue
 * workers together stay under BGG's rate limit.
 */
class BggClient
{
    private const RATE_LIMIT_RETRIES = 3;

    public function __construct(
        private readonly CollectionParser $collectionParser = new CollectionParser,
        private readonly ThingParser $thingParser = new ThingParser,
    ) {}

    /**
     * The raw XML of a GeekList with its comments (legacy xmlapi; xmlapi2 has no GeekList
     * endpoint).
     *
     * @throws BggQueuedException while BGG is still preparing it
     */
    public function geeklistXml(int $geeklistId): string
    {
        $response = $this->get("/xmlapi/geeklist/{$geeklistId}", ['comments' => 1]);

        if ($response->status() === 202) {
            throw new BggQueuedException("GeekList {$geeklistId} is queued at BGG");
        }

        $this->ensureSuccessful($response, "GeekList {$geeklistId}");

        return $response->body();
    }

    /**
     * A user's collection, base games and expansions, merged per game.
     *
     * @return array<int, array<string, mixed>> keyed by BGG id
     *
     * @throws BggQueuedException while BGG is still preparing it
     * @throws BggUserNotFoundException when the username doesn't exist
     */
    public function collection(string $username): array
    {
        // BGG lists expansions as base games unless they're asked for separately, so this
        // takes two requests: everything but expansions, then only expansions.
        $base = $this->collectionXml($username, ['excludesubtype' => 'boardgameexpansion']);
        $expansions = $this->collectionXml($username, ['subtype' => 'boardgameexpansion']);

        $items = $this->collectionParser->parse($base, 'boardgame');

        foreach ($this->collectionParser->parse($expansions, 'boardgameexpansion') as $id => $item) {
            $items[$id] = $item;
        }

        return $items;
    }

    /**
     * Details for up to thing_batch_size games.
     *
     * @param  array<int>  $ids
     * @return array<int, array<string, mixed>> keyed by BGG id
     */
    public function things(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $response = $this->get('/xmlapi2/thing', ['id' => implode(',', $ids), 'stats' => 1]);
        $this->ensureSuccessful($response, 'thing '.implode(',', $ids));

        return $this->thingParser->parse($response->body());
    }

    private function collectionXml(string $username, array $params): string
    {
        $response = $this->get('/xmlapi2/collection', ['username' => $username, 'stats' => 1, 'version' => 1, ...$params]);

        if ($response->status() === 202) {
            throw new BggQueuedException("Collection for {$username} is queued at BGG");
        }

        $body = $response->body();

        // Unknown usernames come back as 200 (or 400/404) with an <errors> document.
        if (str_contains($body, '<errors>') || in_array($response->status(), [400, 404], true)) {
            $message = $this->errorMessage($body) ?? 'Unknown error';
            if (stripos($message, 'invalid username') !== false || $response->status() === 404) {
                throw new BggUserNotFoundException("BoardGameGeek has no user named \"{$username}\".");
            }
            throw new BggException("BoardGameGeek returned an error: {$message}");
        }

        $this->ensureSuccessful($response, "collection {$username}");

        return $body;
    }

    /**
     * One page of GeekList items from BGG's web API (the JSON the website itself reads).
     * Its rendered bodies are the only place that turns [imageid=N] into photo URLs. It is
     * public and undocumented, so it gets no token, and callers should treat any failure
     * as "no photos".
     *
     * @return array{data: list<array<string, mixed>>, pagination: array{total: int, perPage: int}}
     */
    public function geeklistItemsPage(int $geeklistId, int $page): array
    {
        $response = $this->send(
            rtrim(config('bgg.web_api_url'), '/').'/listitem',
            ['listid' => $geeklistId, 'page' => $page],
            ['Accept' => 'application/json'],
        );

        $this->ensureSuccessful($response, "GeekList {$geeklistId} page {$page}");
        $json = $response->json();

        if (! is_array($json) || ! is_array($json['data'] ?? null) || ! isset($json['pagination']['total'])) {
            throw new BggException("Unexpected response for GeekList {$geeklistId} page {$page}");
        }

        return $json;
    }

    private function get(string $path, array $query): Response
    {
        return $this->send(rtrim(config('bgg.base_url'), '/').$path, $query, $this->headers());
    }

    private function send(string $url, array $query, array $headers): Response
    {
        $path = parse_url($url, PHP_URL_PATH);
        $attempt = 0;

        while (true) {
            $this->throttle();

            try {
                $response = Http::withHeaders($headers)
                    ->timeout(config('bgg.timeout_seconds'))
                    ->get($url, $query);
            } catch (ConnectionException $e) {
                throw new BggException('Could not reach BoardGameGeek: '.$e->getMessage(), previous: $e);
            }

            if ($response->status() !== 429 || ++$attempt > self::RATE_LIMIT_RETRIES) {
                return $response;
            }

            $wait = (int) ($response->header('Retry-After') ?: 5 * $attempt);
            Log::warning("BGG rate limit hit on {$path}, waiting {$wait}s");
            sleep(min($wait, 60));
        }
    }

    private function headers(): array
    {
        $headers = ['Accept' => 'application/xml'];

        if (filled(config('bgg.token'))) {
            $headers['Authorization'] = 'Bearer '.config('bgg.token');
        }

        return $headers;
    }

    private function throttle(): void
    {
        $intervalMs = (int) config('bgg.min_request_interval_ms');
        if ($intervalMs <= 0) {
            return;
        }

        Cache::lock('bgg:throttle', 30)->block(120, function () use ($intervalMs) {
            $last = (float) Cache::get('bgg:last-request-at', 0);
            $wait = $last + $intervalMs / 1000 - microtime(true);

            if ($wait > 0) {
                usleep((int) ($wait * 1_000_000));
            }

            Cache::put('bgg:last-request-at', microtime(true), 300);
        });
    }

    private function ensureSuccessful(Response $response, string $what): void
    {
        if ($response->status() === 401 || $response->status() === 403) {
            throw new BggException('BoardGameGeek refused the request. Check BGG_TOKEN.');
        }

        if (! $response->successful()) {
            throw new BggException("BoardGameGeek returned HTTP {$response->status()} for {$what}");
        }
    }

    private function errorMessage(string $body): ?string
    {
        $xml = Xml::load($body);
        if ($xml instanceof SimpleXMLElement) {
            $message = $xml->error->message ?? $xml->error ?? null;
            if ($message !== null && trim((string) $message) !== '') {
                return trim((string) $message);
            }
        }

        return null;
    }
}
