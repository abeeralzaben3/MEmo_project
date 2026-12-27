<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkillCategory extends Model
{
    protected $fillable = [
    'learning_domain_id',
    'code',
    'name',
    'name_ar',
];
}
