<?php

use App\Models\BggUser;
use Illuminate\Support\Facades\Schedule;

// Checks every 10 minutes but only syncs when the catalog is older than
// BGG_GEEKLIST_TTL_HOURS (or has never been synced, e.g. on first boot).
Schedule::command('inserts:sync-geeklist --if-stale')->everyTenMinutes()->withoutOverlapping();

// Removes usernames nobody has looked up for 90 days, with their collections.
Schedule::command('model:prune', ['--model' => [BggUser::class]])->daily();
