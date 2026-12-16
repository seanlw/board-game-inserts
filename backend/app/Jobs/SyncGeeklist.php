<?php

namespace App\Jobs;

use App\Models\SyncState;
use App\Services\Bgg\BggQueuedException;
use App\Services\GeeklistSyncer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Re-reads the whole GeekList. BGG can take a minute or two to prepare it (HTTP 202). */
class SyncGeeklist implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $maxExceptions = 3;

    public int $uniqueFor = 3600;

    public function __construct()
    {
        $this->onQueue('background');
    }

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addMinutes(30);
    }

    public function handle(GeeklistSyncer $syncer): void
    {
        $state = SyncState::for(SyncState::GEEKLIST);
        $state->update(['status' => 'syncing', 'started_at' => $state->started_at ?? now()]);

        try {
            $stats = $syncer->sync();
        } catch (BggQueuedException) {
            $this->release(30);

            return;
        }

        $state->update([
            'status' => 'idle',
            'error' => null,
            'meta' => $stats,
            'started_at' => null,
            'finished_at' => now(),
        ]);
    }

    public function failed(?Throwable $e): void
    {
        SyncState::for(SyncState::GEEKLIST)->update([
            'status' => 'failed',
            'error' => $e?->getMessage(),
            'started_at' => null,
        ]);
    }
}
