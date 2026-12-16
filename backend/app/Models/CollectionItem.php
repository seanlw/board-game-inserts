<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One game in a user's BGG collection. The table's key is (bgg_user_id, bgg_id), which
 * Eloquent can't model, so rows are only ever written with upsert/delete queries.
 */
class CollectionItem extends Model
{
    protected $primaryKey = null;

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'own' => 'boolean',
            'prev_owned' => 'boolean',
            'want_to_play' => 'boolean',
            'want_to_buy' => 'boolean',
            'wishlist' => 'boolean',
            'preordered' => 'boolean',
            'for_trade' => 'boolean',
            'user_rating' => 'float',
            'bgg_modified_at' => 'datetime',
            'version' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(BggUser::class, 'bgg_user_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'bgg_id', 'bgg_id');
    }
}
