<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeeklistEntry extends Model
{
    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'image_urls' => 'array',
            'image_ids' => 'array',
            'photo_urls' => 'array',
            'posted_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'bgg_id', 'bgg_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(InsertLink::class)->orderBy('position');
    }

    public function geeklistUrl(): string
    {
        $listId = config('bgg.geeklist_id');

        return "https://boardgamegeek.com/geeklist/{$listId}/item/{$this->id}#item{$this->id}";
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'bggId' => $this->bgg_id,
            'title' => $this->title,
            'designer' => $this->designer,
            'excerpt' => $this->excerpt,
            'username' => $this->username,
            // Pictures linked in the post first, then its BGG gallery photos.
            'imageUrls' => array_values(array_unique([...$this->image_urls ?? [], ...$this->photo_urls ?? []])),
            'thumbs' => $this->thumbs,
            'commentCount' => $this->comment_count,
            'postedAt' => $this->posted_at?->toIso8601String(),
            'editedAt' => $this->edited_at?->toIso8601String(),
            'geeklistUrl' => $this->geeklistUrl(),
            'links' => $this->links->map(fn (InsertLink $link) => $link->toApi())->values(),
        ];
    }
}
