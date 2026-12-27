<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionRoomState extends Model
{
    protected $primaryKey = 'session_id';
    public $incrementing = false;
    protected $fillable = ['session_id', 'plan_activity_id', 'board', 'interaction', 'revision'];
    protected $casts = ['board' => 'array', 'interaction' => 'array', 'revision' => 'integer'];
}
