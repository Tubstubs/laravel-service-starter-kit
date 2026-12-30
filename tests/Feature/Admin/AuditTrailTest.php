<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    // Sees the trail, but not the Categories module.
    Role::findOrCreate('Auditor')->syncPermissions([Permission::AuditView, Permission::ListsExport]);

    $this->admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create(['name' => 'Sam Cruz']);
    $this->auditor = User::factory()->withRole('Auditor')->create(['name' => 'Helen Reyes']);
});

/**
 * @param  array<string, mixed>|null  $old
 * @param  array<string, mixed>|null  $new
 */
function auditEntry(Model $record, ?array $old = null, ?array $new = null, ?User $by = null, ?string $reason = null, AuditEvent $event = AuditEvent::Updated): AuditLog
{
    return app(AuditLogService::class)->record($event, $record, request(), $by, $old, $new, $reason);
}

/**
 * The deferred rows of the list at this address.
 *
 * @return list<array<string, mixed>>
 */
function auditRows(User $viewer, string $query = ''): array
{
    $rows = [];

    test()->actingAs($viewer)->get('/admin/audit-trail'.$query)->assertOk()
        ->assertInertia(function (Assert $page) use (&$rows): void {
            $page->component('admin/audit-trail/Index')->loadDeferredProps(function (Assert $reload) use (&$rows): void {
                $rows = $reload->toArray()['props']['rows']['data'];
            });
        });

    return $rows;
}

test('adding, editing and deleting a record is logged with its old and new values', function () {
    $this->actingAs($this->admin)->post('/categories', ['name' => 'Supplies', 'is_active' => true]);
    $category = Category::query()->sole();
    $this->actingAs($this->admin)->put("/categories/{$category->id}", ['name' => 'Office Supplies', 'is_active' => true]);
    $this->actingAs($this->admin)->delete("/categories/{$category->id}");

    [$added, $edited, $deleted] = AuditLog::query()->where('auditable_type', Category::class)->orderBy('id')->get()->all();

    expect([$added->event, $edited->event, $deleted->event])->toBe([AuditEvent::Created, AuditEvent::Updated, AuditEvent::Deleted])
        ->and($edited->old_values)->toBe(['name' => 'Supplies'])
        ->and($edited->new_values)->toBe(['name' => 'Office Supplies'])
        ->and($edited->user_id)->toBe($this->admin->id)
        // A record that is gone keeps its name in the trail.
        ->and(auditRows($this->admin, '?filter[event]=deleted')[0]['record'])->toBe('Office Supplies');
});

test('the list filters by user, module, action, date and record', function () {
    $category = Category::factory()->create();
    $edit = auditEntry($category, ['name' => 'Old'], ['name' => 'New'], $this->auditor);
    $onAccount = auditEntry($this->auditor, ['name' => 'A'], ['name' => 'B'], $this->admin);
    $this->travelTo(now()->addDays(3));
    $later = auditEntry($category, by: $this->auditor, event: AuditEvent::Exported);
    $day = now()->toDateString();

    $ids = fn (string $query): array => array_column(auditRows($this->admin, $query), 'id');

    expect($ids("?filter[user]={$this->auditor->id}"))->toBe([$later->id, $edit->id])
        ->and($ids('?filter[module]=accounts'))->toBe([$onAccount->id])
        ->and($ids('?filter[event]=exported'))->toBe([$later->id])
        ->and($ids("?filter[date]={$day}"))->toBe([$later->id])
        ->and($ids("?filter[record]=Category-{$category->id}"))->toHaveCount(3)->toContain($edit->id, $later->id)
        ->and($ids('?filter[record]=nonsense'))->toBe([]);
});

test('search finds a record by its name and who made the change', function () {
    $entry = auditEntry(Category::factory()->create(['name' => 'Supplies']), by: $this->auditor);
    auditEntry(Category::factory()->create(['name' => 'Equipment']));

    expect(array_unique(array_column(auditRows($this->admin, '?search=suppl'), 'record')))->toBe(['Supplies'])
        ->and(array_column(auditRows($this->admin, '?search=helen'), 'id'))->toContain($entry->id);
});

test('an entry shows old and new values in words', function () {
    $log = auditEntry(
        Category::factory()->create(['name' => 'Supplies']),
        ['updated_by' => $this->auditor->id, 'is_active' => true, 'starts_on' => '2025-06-01'],
        ['updated_by' => $this->admin->id, 'is_active' => false, 'starts_on' => null],
        $this->auditor,
        'No longer used',
    );

    $this->actingAs($this->admin)->get(route('admin.audit-trail.show', $log))->assertInertia(fn (Assert $page) => $page
        ->component('admin/audit-trail/Show')
        ->where('entry.record', 'Supplies')
        ->where('entry.user', 'Helen Reyes')
        ->where('entry.reason', 'No longer used')
        ->where('entry.changes', [
            ['label' => 'Active', 'old' => 'Yes', 'new' => 'No'],
            ['label' => 'Starts On', 'old' => 'Jun 1, 2025', 'new' => null],
            ['label' => 'Updated By', 'old' => 'Helen Reyes', 'new' => 'Sam Cruz'],
        ]));
});

test('someone who may not open a module sees that its record changed, but not which or what', function () {
    $category = Category::factory()->create(['name' => 'Confidential']);
    $log = auditEntry($category, ['name' => 'Old name'], ['name' => 'Confidential'], $this->admin, 'Secret plan');

    $this->actingAs($this->auditor)->get(route('admin.audit-trail.show', $log))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entry.is_private', true)
            ->where('entry.record', "No. {$category->id}")
            ->where('entry.changes', [])
            ->where('entry.reason', null))
        ->assertDontSee('Confidential')->assertDontSee('Secret plan');

    // The search would otherwise say which record it is.
    expect(array_column(auditRows($this->auditor, '?search=Confidential'), 'id'))->not->toContain($log->id)
        ->and(array_column(auditRows($this->admin, '?search=Confidential'), 'id'))->toContain($log->id);
});

test('an entry can never be changed or deleted', function (Closure $change) {
    $log = auditEntry(Category::factory()->create());

    expect(fn () => $change($log))->toThrow(LogicException::class);
    expect($log->fresh()?->reason)->toBeNull();
})->with([
    'edit' => [fn (AuditLog $log) => $log->update(['reason' => 'changed'])],
    'delete' => [fn (AuditLog $log) => $log->delete()],
    'edit by query' => [fn (AuditLog $log) => AuditLog::query()->update(['reason' => 'changed'])],
    'delete by query' => [fn (AuditLog $log) => AuditLog::query()->delete()],
]);
