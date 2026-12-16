<?php

namespace App\Models;

use App\Jobs\SyncCollection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BggUser extends Model
{
    use Prunable;

    public const QUEUED = 'queued';

    public const SYNCING = 'syncing';

    public const READY = 'ready';

    public const FAILED = 'failed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sync_requested_at' => 'datetime',
            'synced_at' => 'datetime',
            'last_viewed_at' => 'datetime',
        ];
    }

    public static function keyFor(string $username): string
    {
        return mb_strtolower(trim($username));
    }

    public static function findByUsername(string $username): ?self
    {
        return static::where('username_key', static::keyFor($username))->first();
    }

    public function collectionItems(): HasMany
    {
        return $this->hasMany(CollectionItem::class);
    }

    public function isSyncing(): bool
    {
        return in_array($this->status, [self::QUEUED, self::SYNCING], true);
    }

    public function isStale(): bool
    {
        return $this->synced_at === null
            || $this->synced_at->lt(now()->subHours(config('bgg.collection_ttl_hours')));
    }

    /**
     * Whether looking this user up should start a new collection sync: never synced, out
     * of date, or a previous attempt that failed or got stuck a while ago.
     */
    public function needsSync(): bool
    {
        $requestedLongAgo = $this->sync_requested_at === null
            || $this->sync_requested_at->lt(now()->subMinutes(15));

        return match ($this->status) {
            self::QUEUED, self::SYNCING => $requestedLongAgo,
            self::FAILED => $this->sync_requested_at === null || $this->sync_requested_at->lt(now()->subMinutes(10)),
            default => $this->isStale(),
        };
    }

    /** Queues a collection sync, optionally held back $delaySeconds. */
    public function requestSync(int $delaySeconds = 0): void
    {
        $this->forceFill([
            'status' => self::QUEUED,
            'error' => null,
            'sync_requested_at' => now(),
        ])->save();

        SyncCollection::dispatch($this->id)->delay(now()->addSeconds($delaySeconds));
    }

    /** Usernames nobody has looked at for 90 days are removed with their collections. */
    public function prunable(): Builder
    {
        return static::where('last_viewed_at', '<', now()->subDays(90));
    }
}
