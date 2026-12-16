<?php

namespace Tests\Feature;

use App\Jobs\SyncCollection;
use App\Models\BggUser;
use App\Models\CollectionItem;
use App\Models\Game;
use App\Services\GeeklistSyncer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        app(GeeklistSyncer::class)->import($this->fixture('geeklist.xml'));
    }

    private function readyUser(): BggUser
    {
        $user = BggUser::create([
            'username' => 'Tester',
            'username_key' => 'tester',
            'status' => BggUser::READY,
            'synced_at' => now(),
            'sync_requested_at' => now(),
        ]);

        Game::whereKey(13)->update(['details_synced_at' => now(), 'min_players' => 3, 'max_players' => 4]);
        Game::create(['bgg_id' => 926, 'name' => 'Catan: Cities & Knights', 'type' => 'boardgameexpansion', 'base_game_ids' => [13], 'details_synced_at' => now()]);
        Game::create(['bgg_id' => 555, 'name' => 'No Inserts Game', 'details_synced_at' => now()]);

        foreach ([13, 926, 555] as $id) {
            CollectionItem::insert([
                'bgg_user_id' => $user->id,
                'bgg_id' => $id,
                'own' => $id !== 555,
                'wishlist' => $id === 555,
                'bgg_modified_at' => $id === 13 ? '2026-12-01 10:00:00' : null,
                'version' => $id === 13 ? json_encode(['id' => 9001, 'name' => '25th Anniversary Edition', 'year' => 2020]) : null,
            ]);
        }

        return $user;
    }

    public function test_health(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_looking_up_a_new_user_starts_a_sync(): void
    {
        $this->getJson('/api/users/NewPerson')
            ->assertOk()
            ->assertJson(['username' => 'NewPerson', 'status' => 'queued', 'syncedAt' => null]);

        Queue::assertPushed(SyncCollection::class, 1);

        // Asking again while it's queued doesn't queue a second sync, whatever the case.
        $this->getJson('/api/users/newperson')->assertOk();
        Queue::assertPushed(SyncCollection::class, 1);
    }

    public function test_a_fresh_collection_is_not_synced_again(): void
    {
        $this->readyUser();

        $this->getJson('/api/users/tester')
            ->assertOk()
            ->assertJson(['status' => 'ready', 'gameCount' => 3, 'gamesWithInserts' => 1]);

        Queue::assertNotPushed(SyncCollection::class);
    }

    public function test_invalid_usernames_are_rejected(): void
    {
        $this->getJson('/api/users/'.urlencode('<script>'))->assertStatus(422);
    }

    public function test_games_list_includes_insert_counts_and_base_game_inserts(): void
    {
        $this->readyUser();

        $games = collect($this->getJson('/api/users/tester/games')->assertOk()->json('games'))->keyBy('bggId');

        $this->assertSame(2, $games[13]['entryCount']);
        $this->assertSame(['thingiverse', 'printables', 'makerworld', 'cults3d'], $games[13]['sources']);
        $this->assertTrue($games[13]['collection']['own']);
        $this->assertSame('2026-12-01T10:00:00+00:00', $games[13]['collection']['modifiedAt']);
        $this->assertNull($games[555]['collection']['modifiedAt']);
        $this->assertSame('25th Anniversary Edition', $games[13]['collection']['version']['name']);
        $this->assertNull($games[555]['collection']['version']);

        $this->assertSame(0, $games[926]['entryCount']);
        $this->assertSame([['bggId' => 13, 'name' => 'Catan', 'entryCount' => 2]], $games[926]['baseGamesWithInserts']);

        $this->assertTrue($games[555]['collection']['wishlist']);
    }

    public function test_game_detail_lists_entries_base_game_inserts_and_expansions(): void
    {
        $this->readyUser();

        $this->getJson('/api/games/13')
            ->assertOk()
            ->assertJsonPath('game.name', 'Catan')
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.id', 1001)
            ->assertJsonPath('entries.0.links.0.source', 'thingiverse')
            ->assertJsonPath('entries.0.geeklistUrl', 'https://boardgamegeek.com/geeklist/186909/item/1001#item1001')
            ->assertJsonCount(0, 'expansions');

        $this->getJson('/api/games/926')
            ->assertOk()
            ->assertJsonCount(0, 'entries')
            ->assertJsonPath('baseGames.0.game.bggId', 13)
            ->assertJsonCount(2, 'baseGames.0.entries');

        $this->getJson('/api/games/123456')->assertNotFound();
    }

    public function test_catalog_search_filter_and_paging(): void
    {
        $this->getJson('/api/catalog')->assertOk()->assertJson(['total' => 2])->assertJsonPath('games.0.name', 'Catan');

        $this->getJson('/api/catalog?q=seafar')->assertOk()->assertJson(['total' => 1])->assertJsonPath('games.0.bggId', 325);
        $this->getJson('/api/catalog?source=cults3d')->assertOk()->assertJson(['total' => 1])->assertJsonPath('games.0.bggId', 13);
        $this->getJson('/api/catalog?source=nope')->assertUnprocessable();
    }

    public function test_stats(): void
    {
        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJson(['games' => 2, 'entries' => 3, 'links' => 6])
            ->assertJsonPath('sources.0.source', 'thingiverse');
    }

    public function test_lookups_that_start_a_sync_are_rate_limited_per_client(): void
    {
        config(['bgg.syncs_per_minute' => 2]);

        $this->getJson('/api/users/first')->assertOk();
        $this->getJson('/api/users/second')->assertOk();
        $this->getJson('/api/users/third')->assertStatus(429);
        Queue::assertPushed(SyncCollection::class, 2);

        // Looking at a collection that doesn't need a sync still works.
        $this->readyUser();
        $this->getJson('/api/users/tester')->assertOk();
        $this->postJson('/api/users/fourth/sync')->assertStatus(429);
    }

    public function test_past_the_global_budget_syncs_are_delayed_not_refused(): void
    {
        config(['bgg.syncs_per_minute' => 100, 'bgg.syncs_per_minute_total' => 2]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.1'])->getJson('/api/users/one')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.2'])->getJson('/api/users/two')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.3'])->getJson('/api/users/three')
            ->assertOk()
            ->assertJson(['status' => 'queued']);

        Queue::assertPushed(SyncCollection::class, 3);
        Queue::assertPushed(SyncCollection::class, fn ($job) => $job->delay !== null && now()->diffInSeconds($job->delay) > 0);
    }

    public function test_ipv6_clients_are_limited_per_64(): void
    {
        config(['bgg.syncs_per_minute' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2::a'])->getJson('/api/users/one')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2::b'])->getJson('/api/users/two')->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:3::a'])->getJson('/api/users/three')->assertOk();
    }

    public function test_forwarded_ips_from_public_addresses_are_ignored(): void
    {
        config(['bgg.syncs_per_minute' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->withHeader('X-Forwarded-For', '198.51.100.1')->getJson('/api/users/one')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->withHeader('X-Forwarded-For', '198.51.100.2')->getJson('/api/users/two')->assertStatus(429);
    }
}
