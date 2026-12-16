<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $primaryKey = 'bgg_id';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'base_game_ids' => 'array',
            'weight' => 'float',
            'rating' => 'float',
            'details_synced_at' => 'datetime',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(GeeklistEntry::class, 'bgg_id', 'bgg_id');
    }

    public function isExpansion(): bool
    {
        return $this->type === 'boardgameexpansion';
    }

    /** The shape every API response uses for a game. */
    public function toSummary(): array
    {
        return [
            'bggId' => $this->bgg_id,
            'name' => $this->name,
            'type' => $this->type,
            'isExpansion' => $this->isExpansion(),
            'yearPublished' => $this->year_published,
            'imageUrl' => $this->image_url,
            'thumbnailUrl' => $this->thumbnail_url,
            'minPlayers' => $this->min_players,
            'maxPlayers' => $this->max_players,
            'playingTime' => $this->playing_time,
            'weight' => $this->weight,
            'rating' => $this->rating,
            'rank' => $this->rank,
            'baseGameIds' => $this->base_game_ids ?? [],
        ];
    }
}
