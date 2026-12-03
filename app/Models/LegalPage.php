<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;

class LegalPage extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'content',
        'updated_by',
    ];

    public function updater()
    {
        return $this->belongsTo(Developer::class, 'updated_by');
    }
}
