<?php

namespace App\Console\Commands;

use App\Jobs\SyncGameDetails;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncGameDetailsCommand extends Command
{
    protected $signature = 'inserts:sync-game-details {--all : Refresh every game, not only missing or outdated ones}';

    protected $description = 'Queue jobs that fetch game details (players, weight, rank...) from BoardGameGeek';

    public function handle(): int
    {
        $ids = DB::table('games')->pluck('bgg_id')->all();

        if ($this->option('all')) {
            DB::table('games')->update(['details_synced_at' => null]);
        }

        $count = SyncGameDetails::dispatchForStale($ids, 'background');
        $this->info("Queued details for {$count} games.");

        return self::SUCCESS;
    }
}
