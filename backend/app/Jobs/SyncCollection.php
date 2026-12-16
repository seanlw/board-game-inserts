<?php

namespace App\Jobs;

use App\Models\BggUser;
use App\Services\Bgg\BggQueuedException;
use App\Services\Bgg\BggUserNotFoundException;
use App\Services\CollectionSyncer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fetches one user's collection. BGG usually answers the first request with "queued"
 * (HTTP 202) while it builds the collection, so the job puts itself back on the queue for
 * a few seconds and asks again, until retryUntil() gives up.
 */
class SyncCollection implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $maxExceptions = 3;

    public function __construct(public int $bggUserId) {}

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addMinutes(10);
    }

    public function handle(CollectionSyncer $syncer): void
    {
        $user = BggUser::find($this->bggUserId);
        if ($user === null) {
            return;
        }

        $user->update(['status' => BggUser::SYNCING]);

        try {
            $syncer->sync($user);
        } catch (BggQueuedException) {
            $this->release(min(3 + $this->attempts(), 10));

            return;
        } catch (BggUserNotFoundException $e) {
            $user->update(['status' => BggUser::FAILED, 'error' => $e->getMessage()]);

            return;
        }

        $user->update(['status' => BggUser::READY, 'error' => null, 'synced_at' => now()]);
    }

    public function failed(?Throwable $e): void
    {
        Log::warning("Collection sync failed for user {$this->bggUserId}: ".$e?->getMessage());

        BggUser::whereKey($this->bggUserId)->update([
            'status' => BggUser::FAILED,
            'error' => 'BoardGameGeek didn\'t send the collection in time. Please try again in a few minutes.',
        ]);
    }
}
