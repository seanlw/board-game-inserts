<?php

namespace App\Http\Controllers;

use App\Models\SyncState;
use App\Support\Sources;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $state = SyncState::find(SyncState::GEEKLIST);
        $listId = config('bgg.geeklist_id');

        $sources = DB::table('insert_links')
            ->groupBy('source')
            ->select('source', DB::raw('count(*) as count'))
            ->pluck('count', 'source');

        return response()->json([
            'games' => DB::table('geeklist_entries')->distinct()->count('bgg_id'),
            'entries' => DB::table('geeklist_entries')->count(),
            'links' => DB::table('insert_links')->count(),
            'sources' => collect(Sources::sort($sources->keys()->all()))
                ->map(fn ($source) => ['source' => $source, 'count' => (int) $sources[$source]])
                ->values(),
            'geeklist' => [
                'id' => $listId,
                'url' => "https://boardgamegeek.com/geeklist/{$listId}",
                'status' => $state?->status ?? 'never',
                'syncedAt' => $state?->finished_at?->toIso8601String(),
            ],
        ]);
    }
}
