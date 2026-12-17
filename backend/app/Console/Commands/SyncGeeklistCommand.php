<?php

namespace App\Console\Commands;

use App\Jobs\SyncGeeklist;
use App\Models\SyncState;
use App\Services\Bgg\BggQueuedException;
use App\Services\GeeklistSyncer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncGeeklistCommand extends Command
{
    protected $signature = 'inserts:sync-geeklist
        {--if-stale : Only sync when the last sync is older than BGG_GEEKLIST_TTL_HOURS}
        {--now : Sync in this process and wait for BGG, instead of queueing a job}
        {--file= : Import a GeekList XML file you already have, instead of asking BGG}';

    protected $description = 'Read the 3D prints GeekList from BoardGameGeek and update the insert catalog';

    public function handle(GeeklistSyncer $syncer): int
    {
        $state = SyncState::for(SyncState::GEEKLIST);

        if ($this->option('if-stale')) {
            $fresh = $state->finished_at?->gt(now()->subHours(config('bgg.geeklist_ttl_hours')));
            // A failed sync is retried hourly rather than waiting a whole day.
            $recentlyFailed = $state->status === 'failed' && $state->updated_at->gt(now()->subHour());
            if ($fresh || $state->status === 'syncing' || $recentlyFailed) {
                return self::SUCCESS;
            }
        }

        if ($file = $this->option('file')) {
            Log::info("GeekList import started from {$file}");
            $stats = $syncer->import(file_get_contents($file));
            $state->update(['status' => 'idle', 'error' => null, 'meta' => $stats, 'finished_at' => now()]);
            Log::info('GeekList import finished', $stats);
            $this->printStats($stats);

            return self::SUCCESS;
        }

        if (! $this->option('now')) {
            SyncGeeklist::dispatch();
            $state->update(['status' => 'syncing', 'started_at' => now()]);
            Log::info('GeekList sync queued');
            $this->info('GeekList sync queued.');

            return self::SUCCESS;
        }

        Log::info('GeekList sync started (--now)');
        for ($attempt = 1; $attempt <= 20; $attempt++) {
            try {
                $stats = $syncer->sync();
                $state->update(['status' => 'idle', 'error' => null, 'meta' => $stats, 'finished_at' => now()]);
                Log::info('GeekList sync finished', $stats);
                $this->printStats($stats);

                return self::SUCCESS;
            } catch (BggQueuedException) {
                $this->line("BGG is preparing the GeekList, asking again in 30s (attempt {$attempt}/20)...");
                sleep(30);
            }
        }

        Log::error('GeekList sync failed: BGG did not send the GeekList in time');
        $this->error('BGG did not send the GeekList in time. Try again later.');

        return self::FAILURE;
    }

    private function printStats(array $stats): void
    {
        $this->info("Imported {$stats['entries']} entries with {$stats['links']} links for {$stats['games']} games.");
        $this->line('Game details are being fetched in the background.');
    }
}
