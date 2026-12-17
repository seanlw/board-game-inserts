<?php

namespace App\Services;

use App\Jobs\SyncGameDetails;
use App\Jobs\SyncGeeklistPhotos;
use App\Models\GeeklistEntry;
use App\Services\Bgg\BggClient;
use App\Services\Bgg\BggQueuedException;
use App\Services\Bgg\GeeklistParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Reads the GeekList from BGG and replaces the stored entries and links with it. */
class GeeklistSyncer
{
    private const CHUNK = 500;

    public function __construct(
        private readonly BggClient $client,
        private readonly GeeklistParser $parser,
    ) {}

    /**
     * @return array{entries: int, links: int, games: int}
     *
     * @throws BggQueuedException while BGG is still preparing the list
     */
    public function sync(): array
    {
        $id = config('bgg.geeklist_id');
        Log::debug("GeekList: fetching list {$id} from BGG");
        $xml = $this->client->geeklistXml($id);
        Log::debug('GeekList: received '.number_format(strlen($xml)).' bytes of XML');

        return $this->import($xml);
    }

    /** @return array{entries: int, links: int, games: int} */
    public function import(string $xml): array
    {
        $parsed = $this->parser->parse($xml);
        $now = now();
        Log::debug('GeekList: parsed '.count($parsed).' designs');

        $counts = ['games_added' => 0, 'designs_added' => 0, 'designs_updated' => 0, 'designs_removed' => 0,
            'links_removed' => 0, 'links_added' => 0];

        DB::transaction(function () use ($parsed, $now, &$counts) {
            // Placeholder rows for games we haven't fetched details for yet; the name from
            // the GeekList is good enough until SyncGameDetails fills in the rest.
            $games = [];
            foreach ($parsed as $row) {
                $games[$row['entry']['bgg_id']] ??= [
                    'bgg_id' => $row['entry']['bgg_id'],
                    'name' => $row['entry']['object_name'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk(array_values($games), self::CHUNK) as $chunk) {
                $counts['games_added'] += DB::table('games')->insertOrIgnore($chunk);
            }

            $entryRows = array_map(fn ($row) => [
                ...$row['entry'],
                'image_urls' => json_encode($row['entry']['image_urls']),
                'image_ids' => json_encode($row['entry']['image_ids']),
                'created_at' => $now,
                'updated_at' => $now,
            ], $parsed);

            $ids = array_column(array_column($parsed, 'entry'), 'id');
            $existing = 0;
            foreach (array_chunk($ids, 5000) as $chunk) {
                $existing += GeeklistEntry::query()->whereIn('id', $chunk)->count();
            }
            $counts['designs_added'] = count($ids) - $existing;
            $counts['designs_updated'] = $existing;

            foreach (array_chunk($entryRows, self::CHUNK) as $chunk) {
                DB::table('geeklist_entries')->upsert(
                    $chunk,
                    ['id'],
                    ['bgg_id', 'object_name', 'username', 'title', 'designer', 'excerpt', 'body', 'image_urls', 'image_ids',
                        'thumbs', 'comment_count', 'posted_at', 'edited_at', 'updated_at'],
                );
            }

            // Links are rebuilt wholesale; they have no identity of their own worth keeping.
            // Cleared before removing entries, whose links would otherwise go with them uncounted.
            $counts['links_removed'] = DB::table('insert_links')->delete();
            $counts['designs_removed'] = GeeklistEntry::query()->whereNotIn('id', $ids)->delete();
            $linkRows = [];
            foreach ($parsed as $row) {
                foreach ($row['links'] as $link) {
                    $linkRows[] = [
                        ...$link,
                        'geeklist_entry_id' => $row['entry']['id'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($linkRows, self::CHUNK) as $chunk) {
                DB::table('insert_links')->insert($chunk);
            }
            $counts['links_added'] = count($linkRows);
        });

        Log::debug('GeekList: catalog updated', $counts);

        // Game details go first: both share the `background` queue, and the photo sync walks
        // every page of the list, which would leave new games without pictures for minutes.
        $stale = SyncGameDetails::dispatchForStale(
            array_values(array_unique(array_column(array_column($parsed, 'entry'), 'bgg_id'))),
            'background',
        );
        Log::debug("GeekList: queued game details for {$stale} games");

        if (config('bgg.sync_photos')) {
            SyncGeeklistPhotos::dispatch();
            Log::debug('GeekList: queued the photo sync');
        }

        return [
            'entries' => count($parsed),
            'links' => array_sum(array_map(fn ($row) => count($row['links']), $parsed)),
            'games' => count(array_unique(array_column(array_column($parsed, 'entry'), 'bgg_id'))),
        ];
    }
}
