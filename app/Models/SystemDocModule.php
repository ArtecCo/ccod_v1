<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SystemDocModule extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    public function articles(): HasMany
    {
        return $this->hasMany(SystemDoc::class, 'module_id')->orderBy('sort_order')->orderBy('title');
    }
}
