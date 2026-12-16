<?php

namespace App\Services;

use App\Services\Bgg\BggClient;
use Illuminate\Support\Facades\DB;

/** Fills in game details (players, weight, rank, base games...) from the thing endpoint. */
class GameDetailsSyncer
{
    public function __construct(private readonly BggClient $client) {}

    /** @param array<int> $ids */
    public function sync(array $ids): int
    {
        $synced = 0;

        foreach (array_chunk(array_values(array_unique($ids)), config('bgg.thing_batch_size')) as $batch) {
            $games = $this->client->things($batch);
            $now = now();

            $rows = array_map(fn ($game) => [
                ...$game,
                'base_game_ids' => $game['base_game_ids'] === null ? null : json_encode($game['base_game_ids']),
                'details_synced_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_values($games));

            if ($rows !== []) {
                DB::table('games')->upsert($rows, ['bgg_id'], [
                    'name', 'type', 'year_published', 'image_url', 'thumbnail_url', 'min_players',
                    'max_players', 'playing_time', 'weight', 'rating', 'rank', 'base_game_ids',
                    'details_synced_at', 'updated_at',
                ]);
            }

            // Ids BGG no longer knows still count as checked, so they aren't asked for forever.
            $missing = array_diff($batch, array_keys($games));
            if ($missing !== []) {
                DB::table('games')->whereIn('bgg_id', $missing)->update(['details_synced_at' => $now]);
            }

            $synced += count($games);
        }

        return $synced;
    }
}
