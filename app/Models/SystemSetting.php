<?php

namespace App\Models;

use App\Enums\SettingValueType;
use Illuminate\Database\Eloquent\Model;

/**
 * One adjustable value of the app. Read and change these through SystemSettingService.
 *
 * @property int $id
 * @property string $key
 * @property string $value
 * @property SettingValueType $value_type
 * @property string|null $description
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class SystemSetting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'value_type',
        'description',
        'created_by',
        'updated_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value_type' => SettingValueType::class,
        ];
    }
}
