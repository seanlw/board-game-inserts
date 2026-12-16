<?php

namespace App\Jobs;

use App\Services\GameDetailsSyncer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/** Fetches details for a batch of games, 20 per request. */
class SyncGameDetails implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Games per job: 10 requests, so a job never holds a worker for long. */
    public const JOB_SIZE = 200;

    public int $timeout = 600;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public int $uniqueFor = 3600;

    /** @param array<int> $ids */
    public function __construct(public array $ids) {}

    /**
     * Queues jobs for the games among $ids whose details are missing or out of date.
     *
     * @param  array<int>  $ids
     */
    public static function dispatchForStale(array $ids, string $queue): int
    {
        if ($ids === []) {
            return 0;
        }

        $cutoff = now()->subDays(config('bgg.game_details_ttl_days'));
        $stale = [];

        foreach (array_chunk($ids, 5000) as $chunk) {
            $fresh = DB::table('games')
                ->whereIn('bgg_id', $chunk)
                ->where('details_synced_at', '>=', $cutoff)
                ->pluck('bgg_id')
                ->all();
            array_push($stale, ...array_diff($chunk, $fresh));
        }

        sort($stale);
        foreach (array_chunk($stale, self::JOB_SIZE) as $batch) {
            static::dispatch($batch)->onQueue($queue);
        }

        return count($stale);
    }

    public function uniqueId(): string
    {
        return md5(implode(',', $this->ids));
    }

    public function handle(GameDetailsSyncer $syncer): void
    {
        $syncer->sync($this->ids);
    }
}
