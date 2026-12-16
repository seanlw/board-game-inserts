<?php

namespace App\Jobs;

use App\Services\GeeklistPhotoSyncer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/** Refreshes the gallery photos of every GeekList entry; runs after each GeekList import. */
class SyncGeeklistPhotos implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct()
    {
        $this->onQueue('background');
    }

    public function handle(GeeklistPhotoSyncer $syncer): void
    {
        Log::info('GeekList photos synced', $syncer->sync());
    }
}
