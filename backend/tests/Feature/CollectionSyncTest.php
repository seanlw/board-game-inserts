<?php

namespace Tests\Feature;

use App\Jobs\SyncCollection;
use App\Jobs\SyncGameDetails;
use App\Models\BggUser;
use App\Models\CollectionItem;
use App\Models\Game;
use App\Services\CollectionSyncer;
use App\Services\GameDetailsSyncer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CollectionSyncTest extends TestCase
{
    use RefreshDatabase;

    private function fakeCollection(int $queuedResponses = 0): void
    {
        $base = Http::sequence();
        for ($i = 0; $i < $queuedResponses; $i++) {
            $base->push('<message>Please try again later</message>', 202);
        }
        $base->push($this->fixture('collection-base.xml'))->push($this->fixture('collection-base.xml'));

        Http::fake([
            'boardgamegeek.com/xmlapi2/collection?*subtype=boardgameexpansion*' => function ($request) use ($base) {
                return str_contains($request->url(), 'excludesubtype')
                    ? $base($request)
                    : Http::response($this->fixture('collection-expansions.xml'));
            },
        ]);
    }

    private function user(string $username = 'tester'): BggUser
    {
        return BggUser::create(['username' => $username, 'username_key' => strtolower($username), 'status' => BggUser::QUEUED]);
    }

    public function test_the_job_stores_the_collection_and_marks_the_user_ready(): void
    {
        Queue::fake([SyncGameDetails::class]);
        $this->fakeCollection();
        $user = $this->user();

        (new SyncCollection($user->id))->handle(app(CollectionSyncer::class));

        $user->refresh();
        $this->assertSame(BggUser::READY, $user->status);
        $this->assertNotNull($user->synced_at);

        $this->assertEqualsCanonicalizing([13, 555, 926], CollectionItem::where('bgg_user_id', $user->id)->pluck('bgg_id')->all());
        $this->assertSame('boardgameexpansion', Game::find(926)->type);
        $this->assertSame(624, Game::find(13)->rank);
        $this->assertSame(
            '2024-05-06 07:08:09',
            CollectionItem::where('bgg_user_id', $user->id)->where('bgg_id', 13)->first()->bgg_modified_at->format('Y-m-d H:i:s'),
        );

        $this->assertSame(
            '25th Anniversary Edition',
            CollectionItem::where('bgg_user_id', $user->id)->where('bgg_id', 13)->first()->version['name'],
        );
        Http::assertSent(fn ($request) => str_contains($request->url(), '/xmlapi2/collection') && str_contains($request->url(), 'version=1'));

        Queue::assertPushedOn('details', SyncGameDetails::class);
    }

    public function test_the_job_retries_while_bgg_builds_the_collection(): void
    {
        $this->fakeCollection(queuedResponses: 1);
        $user = $this->user();

        $job = (new SyncCollection($user->id))->withFakeQueueInteractions();
        $job->handle(app(CollectionSyncer::class));

        $job->assertReleased();
        $this->assertSame(BggUser::SYNCING, $user->refresh()->status);
    }

    public function test_an_unknown_username_fails_with_a_clear_message(): void
    {
        Http::fake(['boardgamegeek.com/xmlapi2/collection*' => Http::response(
            '<?xml version="1.0" encoding="utf-8" standalone="yes"?><errors><error><message>Invalid username specified</message></error></errors>',
        )]);
        $user = $this->user('nobody-here');

        (new SyncCollection($user->id))->handle(app(CollectionSyncer::class));

        $user->refresh();
        $this->assertSame(BggUser::FAILED, $user->status);
        $this->assertStringContainsString('no user named "nobody-here"', $user->error);
    }

    public function test_games_dropped_from_the_bgg_collection_are_removed(): void
    {
        Queue::fake();
        $this->fakeCollection();
        $user = $this->user();
        Game::create(['bgg_id' => 42, 'name' => 'Sold Game']);
        CollectionItem::insert(['bgg_user_id' => $user->id, 'bgg_id' => 42, 'own' => true]);

        app(CollectionSyncer::class)->sync($user);

        $this->assertFalse(CollectionItem::where('bgg_user_id', $user->id)->where('bgg_id', 42)->exists());
    }

    public function test_game_details_fill_in_weight_and_base_games(): void
    {
        Http::fake(['boardgamegeek.com/xmlapi2/thing*' => Http::response($this->fixture('things.xml'))]);
        Game::create(['bgg_id' => 926, 'name' => 'C&K placeholder']);
        Game::create(['bgg_id' => 4040, 'name' => 'Deleted from BGG']);

        app(GameDetailsSyncer::class)->sync([926, 13, 4040]);

        $ck = Game::find(926);
        $this->assertSame('Catan: Cities & Knights', $ck->name);
        $this->assertSame([13], $ck->base_game_ids);
        $this->assertSame(2.72, $ck->weight);
        $this->assertNotNull(Game::find(13)->details_synced_at);
        $this->assertNotNull(Game::find(4040)->details_synced_at, 'ids BGG does not return are not asked for again');
    }
}
