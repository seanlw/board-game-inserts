<?php

namespace App\Http\Controllers;

use App\Models\BggUser;
use App\Models\CollectionItem;
use App\Models\Game;
use App\Support\InsertCounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class BggUserController extends Controller
{
    /**
     * The user's sync status. Looking a user up is what starts a sync, the first time and
     * whenever the stored collection is out of date.
     */
    public function show(string $username): JsonResponse
    {
        $user = $this->resolve($username);

        if ($user->needsSync()) {
            $this->startSync($user);
        }

        return response()->json($this->status($user));
    }

    /** "Refresh from BGG": sync now, unless a sync is already under way. */
    public function sync(string $username): JsonResponse
    {
        $user = $this->resolve($username);

        $recentlySynced = $user->synced_at?->gt(now()->subMinute());
        if ((! $user->isSyncing() || $user->needsSync()) && ! $recentlySynced) {
            $this->startSync($user);
        }

        return response()->json($this->status($user), 202);
    }

    public function games(string $username): JsonResponse
    {
        $user = BggUser::findByUsername($username);
        if ($user === null) {
            return response()->json(['message' => 'Look this user up first.'], 404);
        }

        $items = CollectionItem::query()
            ->where('bgg_user_id', $user->id)
            ->with('game')
            ->get()
            ->filter(fn (CollectionItem $item) => $item->game !== null);

        $baseIds = $items->flatMap(fn (CollectionItem $item) => $item->game->base_game_ids ?? [])->unique()->values();
        $counts = InsertCounts::for([...$items->pluck('bgg_id')->all(), ...$baseIds->all()]);
        $baseGames = Game::whereIn('bgg_id', $baseIds)->get(['bgg_id', 'name'])->keyBy('bgg_id');

        $games = $items->map(function (CollectionItem $item) use ($counts, $baseGames) {
            $game = $item->game;
            $own = $counts[$game->bgg_id] ?? null;

            $bases = collect($game->base_game_ids ?? [])
                ->filter(fn ($id) => isset($counts[$id]))
                ->map(fn ($id) => [
                    'bggId' => $id,
                    'name' => $baseGames[$id]->name ?? "Game {$id}",
                    'entryCount' => $counts[$id]['entries'],
                ])
                ->values();

            return [
                ...$game->toSummary(),
                'collection' => [
                    'own' => $item->own,
                    'prevOwned' => $item->prev_owned,
                    'wishlist' => $item->wishlist,
                    'wantToPlay' => $item->want_to_play,
                    'wantToBuy' => $item->want_to_buy,
                    'preordered' => $item->preordered,
                    'forTrade' => $item->for_trade,
                    'userRating' => $item->user_rating,
                    'numPlays' => $item->num_plays,
                    'modifiedAt' => $item->bgg_modified_at?->toIso8601String(),
                    'version' => $item->version,
                ],
                'entryCount' => $own['entries'] ?? 0,
                'linkCount' => $own['links'] ?? 0,
                'sources' => $own['sources'] ?? [],
                'baseGamesWithInserts' => $bases,
            ];
        })->values();

        return response()->json(['games' => $games]);
    }

    /**
     * Each sync costs BGG requests made with our token, and looking up any new username
     * starts one. One client past its limit is refused. Past the global budget, syncs are
     * delayed rather than refused, so a flood from many IPs slows syncs down for a while
     * but never locks everyone out.
     */
    private function startSync(BggUser $user): void
    {
        $perClient = 'bgg-sync:'.$this->clientKey();

        abort_if(
            RateLimiter::tooManyAttempts($perClient, (int) config('bgg.syncs_per_minute')),
            429,
            'Too many BoardGameGeek lookups. Please wait a minute and try again.',
        );
        RateLimiter::hit($perClient);

        $delay = RateLimiter::tooManyAttempts('bgg-sync:all', (int) config('bgg.syncs_per_minute_total'))
            ? RateLimiter::availableIn('bgg-sync:all')
            : 0;
        RateLimiter::hit('bgg-sync:all');

        $user->requestSync($delay);
    }

    /** The client's IP; IPv6 grouped by /64, since one connection usually holds a whole /64. */
    private function clientKey(): string
    {
        $ip = (string) request()->ip();

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return bin2hex(substr((string) inet_pton($ip), 0, 8)).'::/64';
        }

        return $ip;
    }

    private function resolve(string $username): BggUser
    {
        $username = trim($username);
        abort_unless(preg_match('/^[\pL\pN_ .\-]{1,64}$/u', $username) === 1, 422, 'That doesn\'t look like a BoardGameGeek username.');

        $user = BggUser::firstOrCreate(
            ['username_key' => BggUser::keyFor($username)],
            ['username' => $username, 'status' => BggUser::QUEUED],
        );

        $user->forceFill(['last_viewed_at' => now()])->save();

        return $user;
    }

    private function status(BggUser $user): array
    {
        $summary = DB::table('collection_items')
            ->where('bgg_user_id', $user->id)
            ->selectRaw('count(*) as games')
            ->selectRaw('count(*) filter (where exists (select 1 from insert_links l where l.bgg_id = collection_items.bgg_id)) as games_with_inserts')
            ->first();

        $detailsPending = DB::table('collection_items')
            ->join('games', 'games.bgg_id', '=', 'collection_items.bgg_id')
            ->where('collection_items.bgg_user_id', $user->id)
            ->whereNull('games.details_synced_at')
            ->count();

        return [
            'username' => $user->username,
            'status' => $user->status,
            'error' => $user->error,
            'syncedAt' => $user->synced_at?->toIso8601String(),
            'syncRequestedAt' => $user->sync_requested_at?->toIso8601String(),
            'gameCount' => (int) $summary->games,
            'gamesWithInserts' => (int) $summary->games_with_inserts,
            'detailsPending' => $detailsPending,
        ];
    }
}
