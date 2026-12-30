<?php

namespace App\Models;

use App\Enums\Appearance;
use App\Enums\Contrast;
use App\Enums\Motion;
use App\Enums\TextSize;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $failed_login_attempts
 * @property CarbonImmutable|null $locked_until
 * @property CarbonImmutable|null $last_login_at
 * @property bool $is_active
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
        'created_by',
        'updated_by',
    ];

    /**
     * A new account can log in, and has these display settings until the user picks their own
     * (same as the column defaults).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'failed_login_attempts' => 0,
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
            'failed_login_attempts' => 'integer',
            'locked_until' => 'immutable_datetime',
            'last_login_at' => 'immutable_datetime',
            'is_active' => 'boolean',
            'appearance' => Appearance::class,
            'text_size' => TextSize::class,
            'contrast' => Contrast::class,
            'motion' => Motion::class,
        ];
    }

    /**
     * True while too many wrong passwords keep this account from logging in.
     */
    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /**
     * Accounts that may log in. A deactivated account keeps its history but is refused at login.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
