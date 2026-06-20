<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'is_secret'];

    protected $casts = ['is_secret' => 'boolean'];
}
