<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemDoc extends Model
{
    protected $fillable = ['title', 'slug', 'module_id', 'content', 'author_id', 'is_published', 'is_restricted', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_restricted' => 'boolean',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(SystemDocModule::class, 'module_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Developer::class, 'author_id');
    }
}
