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

    public function test_the_job_waits_while_bgg_prepares_the_list_and_then_imports_it(): void
    {
        Queue::fake([SyncGameDetails::class]);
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
