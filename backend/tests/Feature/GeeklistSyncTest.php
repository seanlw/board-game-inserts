<?php

namespace Tests\Feature;

use App\Jobs\SyncGameDetails;
use App\Jobs\SyncGeeklist;
use App\Models\GeeklistEntry;
use App\Models\InsertLink;
use App\Models\SyncState;
use App\Services\GeeklistSyncer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GeeklistSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_stores_entries_links_and_placeholder_games(): void
    {
        Queue::fake();

        $stats = app(GeeklistSyncer::class)->import($this->fixture('geeklist.xml'));

        $this->assertSame(['entries' => 3, 'links' => 6, 'games' => 2], $stats);
        $this->assertDatabaseHas('games', ['bgg_id' => 13, 'name' => 'Catan']);
        $this->assertDatabaseHas('games', ['bgg_id' => 325, 'name' => 'Catan: Seafarers']);
        $this->assertSame(4, InsertLink::where('geeklist_entry_id', 1001)->count());

        Queue::assertPushedOn('background', SyncGameDetails::class, fn ($job) => $job->ids === [13, 325]);
    }

    public function test_a_second_import_removes_entries_that_left_the_list(): void
    {
        Queue::fake();
        $syncer = app(GeeklistSyncer::class);
        $syncer->import($this->fixture('geeklist.xml'));

        $smaller = preg_replace('#<item id="1002".*?</item>#s', '', $this->fixture('geeklist.xml'));
        $syncer->import($smaller);

        $this->assertNull(GeeklistEntry::find(1002));
        $this->assertSame(0, InsertLink::where('geeklist_entry_id', 1002)->count());
        $this->assertNotNull(GeeklistEntry::find(1001));
    }

    public function test_import_logs_what_it_added_and_removed(): void
    {
        Queue::fake();
        Log::spy();
        $syncer = app(GeeklistSyncer::class);

        $syncer->import($this->fixture('geeklist.xml'));
        Log::shouldHaveReceived('debug')->with('GeekList: catalog updated', [
            'games_added' => 2, 'designs_added' => 3, 'designs_updated' => 0, 'designs_removed' => 0,
            'links_removed' => 0, 'links_added' => 6,
        ])->once();

        $smaller = preg_replace('#<item id="1002".*?</item>#s', '', $this->fixture('geeklist.xml'));
        $syncer->import($smaller);
        Log::shouldHaveReceived('debug')->with('GeekList: catalog updated', [
            'games_added' => 0, 'designs_added' => 0, 'designs_updated' => 2, 'designs_removed' => 1,
            'links_removed' => 6, 'links_added' => 5,
        ])->once();
    }

    public function test_the_job_waits_while_bgg_prepares_the_list_and_then_imports_it(): void
    {
        Queue::fake([SyncGameDetails::class]);
        Log::spy();
        Http::fakeSequence('boardgamegeek.com/xmlapi/geeklist/*')
            ->push('<message>Your request has been accepted</message>', 202)
            ->push($this->fixture('geeklist.xml'));

        $first = (new SyncGeeklist)->withFakeQueueInteractions();
        $first->handle(app(GeeklistSyncer::class));
        $first->assertReleased(30);
        $this->assertSame(0, GeeklistEntry::count());

        (new SyncGeeklist)->handle(app(GeeklistSyncer::class));
        $this->assertSame(3, GeeklistEntry::count());

        $state = SyncState::find(SyncState::GEEKLIST);
        $this->assertSame('idle', $state->status);
        $this->assertNotNull($state->finished_at);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-token')
            && str_contains($request->url(), 'comments=1'));

        Log::shouldHaveReceived('info')->with('GeekList sync started (attempt 1)')->twice();
        Log::shouldHaveReceived('info')->with('GeekList sync waiting: BGG is preparing the list, asking again in 30s')->once();
        Log::shouldHaveReceived('info')->with('GeekList sync finished', ['entries' => 3, 'links' => 6, 'games' => 2])->once();
    }

    public function test_the_job_logs_when_it_fails(): void
    {
        Log::spy();

        (new SyncGeeklist)->failed(new \RuntimeException('BGG is down'));

        Log::shouldHaveReceived('error')->with('GeekList sync failed: BGG is down')->once();
        $this->assertSame('failed', SyncState::find(SyncState::GEEKLIST)->status);
    }

    public function test_the_scheduled_command_skips_a_fresh_catalog(): void
    {
        Queue::fake();
        SyncState::for(SyncState::GEEKLIST)->update(['status' => 'idle', 'finished_at' => now()->subHour()]);

        $this->artisan('inserts:sync-geeklist --if-stale')->assertSuccessful();
        Queue::assertNotPushed(SyncGeeklist::class);

        SyncState::for(SyncState::GEEKLIST)->update(['finished_at' => now()->subDays(2)]);
        $this->artisan('inserts:sync-geeklist --if-stale')->assertSuccessful();
        Queue::assertPushed(SyncGeeklist::class);
    }
}
