<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalActivity extends Model
{
    protected $fillable = ['specialist_id', 'title', 'type', 'url', 'details'];

    protected $casts = ['details' => 'array'];
}
