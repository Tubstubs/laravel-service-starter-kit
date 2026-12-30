<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\LazyLoadingViolationException;

test('reading a relationship that was not loaded with with() throws', function () {
    AuditLog::factory()->count(2)->for(User::factory())->create();

    AuditLog::query()->get()->each(fn (AuditLog $log) => $log->user);
})->throws(LazyLoadingViolationException::class);
