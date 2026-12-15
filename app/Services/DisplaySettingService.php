<?php

namespace App\Services;

use App\Enums\Appearance;
use App\Enums\Contrast;
use App\Enums\Motion;
use App\Enums\TextSize;
use App\Models\User;
use Illuminate\Http\Request;

class DisplaySettingService
{
    /** Remembers the last look used in this browser, so the login page can show it. */
    public const COOKIE = 'display';

    /**
     * A logged-in user's own settings, or the last look used in this browser.
     *
     * @return array{appearance: string, text_size: string, contrast: string, motion: string}
     */
    public function for(Request $request): array
    {
        $user = $request->user();

        return $user instanceof User ? $this->forUser($user) : $this->fromCookie($request);
    }

    /**
     * @return array{appearance: string, text_size: string, contrast: string, motion: string}
     */
    public function forUser(User $user): array
    {
        return [
            'appearance' => $user->appearance->value,
            'text_size' => $user->text_size->value,
            'contrast' => $user->contrast->value,
            'motion' => $user->motion->value,
        ];
    }

    /**
     * Anything missing or unexpected in the cookie falls back to the default.
     *
     * @return array{appearance: string, text_size: string, contrast: string, motion: string}
     */
    public function fromCookie(Request $request): array
    {
        $cookie = $request->cookie(self::COOKIE);
        $saved = is_string($cookie) ? json_decode($cookie, true) : null;
        $value = fn (string $key): string => is_array($saved) && is_string($saved[$key] ?? null) ? $saved[$key] : '';

        return [
            'appearance' => (Appearance::tryFrom($value('appearance')) ?? Appearance::System)->value,
            'text_size' => (TextSize::tryFrom($value('text_size')) ?? TextSize::Default)->value,
            'contrast' => (Contrast::tryFrom($value('contrast')) ?? Contrast::System)->value,
            'motion' => (Motion::tryFrom($value('motion')) ?? Motion::System)->value,
        ];
    }
}
