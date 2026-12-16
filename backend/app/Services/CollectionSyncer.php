<?php

namespace App\Services;

use App\Jobs\SyncGameDetails;
use App\Models\BggUser;
use App\Services\Bgg\BggClient;
use App\Services\Bgg\BggQueuedException;
use App\Services\Bgg\BggUserNotFoundException;
use Illuminate\Support\Facades\DB;

/** Fetches a user's collection from BGG and stores it. */
class CollectionSyncer
{
    public function __construct(private readonly BggClient $client) {}

    /**
     * @throws BggQueuedException while BGG is still preparing it
     * @throws BggUserNotFoundException
     */
    public function sync(BggUser $user): int
    {
        $items = $this->client->collection($user->username);
        $now = now();

        DB::transaction(function () use ($user, $items, $now) {
            $known = DB::table('games')->whereIn('bgg_id', array_keys($items))->pluck('details_synced_at', 'bgg_id');

            foreach (array_chunk($items, 500, true) as $chunk) {
                $new = [];
                $update = [];
                foreach ($chunk as $id => $row) {
                    $game = [...$row['game'], 'updated_at' => $now];
                    if (! $known->has($id)) {
                        $new[] = [...$game, 'created_at' => $now];
                    } elseif ($known[$id] === null) {
                        // No thing details yet, so the collection's data is the best we have.
                        $update[] = [...$game, 'created_at' => $now];
                    }
                }

                DB::table('games')->insert($new);
                DB::table('games')->upsert($update, ['bgg_id'], [
                    'name', 'type', 'year_published', 'image_url', 'thumbnail_url',
                    'min_players', 'max_players', 'playing_time', 'rating', 'rank', 'updated_at',
                ]);

                DB::table('collection_items')->upsert(
                    array_map(fn ($id) => [
                        ...$chunk[$id]['item'],
                        'version' => $chunk[$id]['item']['version'] === null ? null : json_encode($chunk[$id]['item']['version']),
                        'bgg_user_id' => $user->id,
                        'bgg_id' => $id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], array_keys($chunk)),
                    ['bgg_user_id', 'bgg_id'],
                    ['own', 'prev_owned', 'want_to_play', 'want_to_buy', 'wishlist', 'preordered',
                        'for_trade', 'user_rating', 'num_plays', 'bgg_modified_at', 'version', 'updated_at'],
                );
            }

            DB::table('collection_items')
                ->where('bgg_user_id', $user->id)
                ->whereNotIn('bgg_id', array_keys($items) ?: [0])
                ->delete();
        });

        SyncGameDetails::dispatchForStale(array_keys($items), 'details');

        return count($items);
    }
}
