<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One setting for the whole app. Read and change these through AppSettingService.
 *
 * @property string $key
 * @property string $value
 */
class AppSetting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['key', 'value'];
}
