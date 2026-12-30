<?php

use App\Concerns\LogsChanges;
use App\Enums\AuditModule;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;

/**
 * @return list<class-string>
 */
function appModels(): array
{
    return array_map(fn (string $file): string => 'App\\Models\\'.basename($file, '.php'), glob(app_path('Models/*.php')) ?: []);
}

test('every model is in the audit trail, or listed here with why it is not', function () {
    // Their services log each change themselves, usually with a reason.
    $loggedByHand = [SystemSetting::class, User::class];

    $notLogged = [
        // The trail itself.
        AuditLog::class,
    ];

    $automatic = array_values(array_filter(appModels(), fn (string $model): bool => in_array(LogsChanges::class, class_uses_recursive($model), true)));

    expect([...$automatic, ...$loggedByHand, ...$notLogged])->toEqualCanonicalizing(appModels());

    foreach ([...$automatic, ...$loggedByHand] as $model) {
        expect(AuditModule::of($model))->not->toBeNull("{$model} belongs to no audit module");
    }
});
