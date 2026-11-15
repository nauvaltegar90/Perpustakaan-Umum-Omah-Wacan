<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Hanya diakses lewat SettingService (BR-58); seeder adalah satu-satunya pengecualian. */
class Setting extends Model
{
    protected $fillable = ['setting_key', 'setting_value'];
}
