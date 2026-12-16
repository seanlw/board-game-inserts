<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Support\InsertCounts;
use App\Support\Sources;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Every game on the GeekList, for browsing inserts whether or not you own the game. */
class CatalogController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', Rule::in(Sources::ORDER)],
            'type' => ['nullable', Rule::in(['boardgame', 'boardgameexpansion'])],
            'sort' => ['nullable', Rule::in(['name', 'popular', 'recent', 'rank'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:12', 'max:96'],
        ]);

        $query = Game::query()
            ->joinSub(
                fn ($sub) => $sub->from('geeklist_entries')
                    ->groupBy('bgg_id')
                    ->select('bgg_id')
                    ->selectRaw('count(*) as entry_count')
                    ->selectRaw('sum(thumbs) as total_thumbs')
                    ->selectRaw('max(coalesce(edited_at, posted_at)) as latest_at'),
                'agg',
                'agg.bgg_id',
                '=',
                'games.bgg_id',
            )
            ->select('games.*', 'agg.entry_count', 'agg.total_thumbs', 'agg.latest_at');

        if ($q = trim((string) ($data['q'] ?? ''))) {
            $query->where('games.name', 'ilike', '%'.addcslashes($q, '%_\\').'%');
        }

        if ($source = $data['source'] ?? null) {
            $query->whereExists(fn ($sub) => $sub->from('insert_links')
                ->whereColumn('insert_links.bgg_id', 'games.bgg_id')
                ->where('insert_links.source', $source));
        }

        if ($type = $data['type'] ?? null) {
            $query->where('games.type', $type);
        }

        match ($data['sort'] ?? 'popular') {
            'name' => $query->orderBy('games.name'),
            'recent' => $query->orderByDesc('agg.latest_at'),
            'rank' => $query->orderByRaw('games.rank asc nulls last'),
            default => $query->orderByDesc('agg.total_thumbs'),
        };
        $query->orderBy('games.bgg_id');

        $page = $query->paginate($data['perPage'] ?? 48);
        $counts = InsertCounts::for($page->getCollection()->pluck('bgg_id')->all());

        return response()->json([
            'games' => $page->getCollection()->map(fn (Game $game) => [
                ...$game->toSummary(),
                'entryCount' => (int) $game->entry_count,
                'linkCount' => $counts[$game->bgg_id]['links'] ?? 0,
                'sources' => $counts[$game->bgg_id]['sources'] ?? [],
                'latestAt' => $game->latest_at ? Carbon::parse($game->latest_at)->toIso8601String() : null,
            ])->values(),
            'page' => $page->currentPage(),
            'lastPage' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }
}
