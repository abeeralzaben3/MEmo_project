<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubSkill extends Model
{
    protected $fillable = [
    'skill_category_id',
    'code',
    'name',
    'name_ar',
];
}
