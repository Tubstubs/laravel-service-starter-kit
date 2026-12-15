<?php

namespace App\Models;

use App\Enums\Appearance;
use App\Enums\Contrast;
use App\Enums\Motion;
use App\Enums\TextSize;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property Appearance $appearance
 * @property TextSize $text_size
 * @property Contrast $contrast
 * @property Motion $motion
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'appearance',
        'text_size',
        'contrast',
        'motion',
    ];

    /**
     * Display settings until the user picks their own (same as the column defaults).
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'appearance' => 'system',
        'text_size' => 'default',
        'contrast' => 'system',
        'motion' => 'system',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'appearance' => Appearance::class,
            'text_size' => TextSize::class,
            'contrast' => Contrast::class,
            'motion' => Motion::class,
        ];
    }
}
