<?php

namespace App\Console\Commands;

use App\Jobs\SyncGeeklistPhotos;
use App\Services\GeeklistPhotoSyncer;
use Illuminate\Console\Command;

class SyncGeeklistPhotosCommand extends Command
{
    protected $signature = 'inserts:sync-geeklist-photos {--now : Run here instead of queueing a job}';

    protected $description = 'Fetch the BGG gallery photos GeekList entries embed (about 210 slow requests)';

    public function handle(GeeklistPhotoSyncer $syncer): int
    {
        if (! $this->option('now')) {
            SyncGeeklistPhotos::dispatch();
            $this->info('Queued a photo sync on the background queue.');

            return self::SUCCESS;
        }

        $stats = $syncer->sync();
        $this->info("Read {$stats['pages']} pages: {$stats['withPhotos']} of {$stats['entries']} entries have photos"
            .($stats['failedPages'] ? ", {$stats['failedPages']} pages failed" : '').'.');

        return self::SUCCESS;
    }
}
