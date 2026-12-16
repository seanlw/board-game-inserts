<?php

namespace App\Services;

use App\Services\Bgg\BggClient;
use App\Services\Bgg\BggException;
use App\Services\Bgg\GeeklistPhotoParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Walks the GeekList's pages on BGG's web API (25 items a page, about 210 pages, one
 * request every couple of seconds through the shared throttle) and stores each entry's
 * gallery photo URLs. Best effort: photos are a nice extra, so when the API stops
 * answering the walk ends and what is stored stays.
 */
class GeeklistPhotoSyncer
{
    private const MAX_FAILURES = 3;

    public function __construct(
        private readonly BggClient $client,
        private readonly GeeklistPhotoParser $parser = new GeeklistPhotoParser,
    ) {}

    /** @return array{pages: int, entries: int, withPhotos: int, failedPages: int} */
    public function sync(): array
    {
        $geeklistId = (int) config('bgg.geeklist_id');
        $stats = ['pages' => 0, 'entries' => 0, 'withPhotos' => 0, 'failedPages' => 0];
        $lastPage = 1;

        for ($page = 1; $page <= $lastPage; $page++) {
            try {
                $json = $this->client->geeklistItemsPage($geeklistId, $page);
            } catch (BggException $e) {
                Log::warning("GeekList photos: page {$page} failed: {$e->getMessage()}");
                if (++$stats['failedPages'] >= self::MAX_FAILURES) {
                    break;
                }

                continue;
            }

            $perPage = max(1, (int) ($json['pagination']['perPage'] ?? 25));
            $lastPage = (int) ceil((int) $json['pagination']['total'] / $perPage);
            $stats['pages']++;

            foreach ($this->parser->parse($json) as $entryId => $urls) {
                // Entries without links aren't stored, so most of these match nothing.
                $updated = DB::table('geeklist_entries')
                    ->where('id', $entryId)
                    ->update(['photo_urls' => json_encode($urls)]);

                $stats['entries'] += $updated;
                $stats['withPhotos'] += $updated && $urls ? 1 : 0;
            }
        }

        return $stats;
    }
}
