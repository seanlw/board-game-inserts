<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GeeklistEntry;
use App\Support\InsertCounts;
use Illuminate\Http\JsonResponse;

class GameController extends Controller
{
    public function show(int $bggId): JsonResponse
    {
        $game = Game::find($bggId);
        abort_if($game === null, 404, 'We don\'t know that game yet.');

        $baseGames = Game::whereIn('bgg_id', $game->base_game_ids ?? [])->get();

        // Expansions of this game that have inserts of their own.
        $expansions = Game::query()
            ->whereRaw('base_game_ids @> ?::jsonb', [json_encode([$bggId])])
            ->whereHas('entries')
            ->orderBy('name')
            ->get();
        $expansionCounts = InsertCounts::for($expansions->pluck('bgg_id')->all());

        return response()->json([
            'game' => $game->toSummary(),
            'entries' => $this->entries($bggId),
            'baseGames' => $baseGames->map(fn (Game $base) => [
                'game' => $base->toSummary(),
                'entries' => $this->entries($base->bgg_id),
            ])->filter(fn ($base) => $base['entries'] !== [])->values(),
            'expansions' => $expansions->map(fn (Game $expansion) => [
                ...$expansion->toSummary(),
                'entryCount' => $expansionCounts[$expansion->bgg_id]['entries'] ?? 0,
            ])->values(),
        ]);
    }

    private function entries(int $bggId): array
    {
        return GeeklistEntry::query()
            ->where('bgg_id', $bggId)
            ->with('links')
            ->orderByDesc('thumbs')
            ->orderByDesc('posted_at')
            ->get()
            ->map(fn (GeeklistEntry $entry) => $entry->toApi())
            ->all();
    }
}
