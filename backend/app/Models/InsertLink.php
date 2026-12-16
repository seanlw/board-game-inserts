<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsertLink extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'from_comment' => 'boolean',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(GeeklistEntry::class, 'geeklist_entry_id');
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'source' => $this->source,
            'label' => $this->label,
            'fromComment' => $this->from_comment,
            'commentUsername' => $this->comment_username,
        ];
    }
}
