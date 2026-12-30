<?php

use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->staff = User::factory()->create()->assignRole('Staff');
});

test('staff can open the categories page and the list loads after it opens', function () {
    Category::factory()->count(3)->create();

    $this->actingAs($this->staff)
        ->get('/categories')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/Index')
            ->missing('rows')
            ->where('canManage', true)
            ->loadDeferredProps(fn (Assert $reload) => $reload->has('rows.data', 3))
        );
});

test('the search box filters by name', function () {
    Category::factory()->create(['name' => 'Office supplies']);
    Category::factory()->create(['name' => 'Vehicles']);
    Category::factory()->create(['name' => 'Furniture']);

    $this->actingAs($this->staff)
        ->get('/categories?search=office')
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('rows.data', 1)
                ->where('rows.data.0.name', 'Office supplies')
            )
        );
});

test('the status filter and the sort run on the server', function () {
    Category::factory()->create(['name' => 'Beta', 'is_active' => true]);
    Category::factory()->create(['name' => 'Alpha', 'is_active' => true]);
    Category::factory()->create(['name' => 'Gamma', 'is_active' => false]);

    $this->actingAs($this->staff)
        ->get('/categories?filter[status]=1&sort=-name')
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('rows.data', 2)
                ->where('rows.data.0.name', 'Beta')
                ->where('rows.data.1.name', 'Alpha')
                ->where('facets.status', ['1' => 2, '0' => 1])
            )
        );
});

test('a role without categories.view gets 403', function () {
    $user = User::factory()->create()->assignRole(Role::findOrCreate('Guest'));

    $this->actingAs($user)->get('/categories')->assertForbidden();
});

test('a role that can only view cannot add, edit or delete', function () {
    $viewer = User::factory()->create()->assignRole(
        Role::findOrCreate('Viewer')->givePermissionTo('categories.view')
    );
    $category = Category::factory()->create();

    $this->actingAs($viewer)->get('/categories')
        ->assertInertia(fn (Assert $page) => $page->where('canManage', false));
    $this->actingAs($viewer)->post('/categories', ['name' => 'New', 'is_active' => true])->assertForbidden();
    $this->actingAs($viewer)->put("/categories/{$category->id}", ['name' => 'Changed', 'is_active' => true])->assertForbidden();
    $this->actingAs($viewer)->delete("/categories/{$category->id}")->assertForbidden();

    expect(Category::count())->toBe(1)
        ->and($category->refresh()->name)->not->toBe('Changed');
});

test('guests are sent to the login page', function () {
    $this->get('/categories')->assertRedirect('/login');
});

test('staff can add a category', function () {
    $this->actingAs($this->staff)
        ->from('/categories')
        ->post('/categories', ['name' => '  Supplies ', 'description' => '', 'is_active' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/categories');

    $category = Category::sole();

    expect($category->name)->toBe('Supplies')
        ->and($category->description)->toBeNull()
        ->and($category->is_active)->toBeTrue();
});

test('names must be unique, but a category can keep its own name', function () {
    $existing = Category::factory()->create(['name' => 'Supplies']);

    $this->actingAs($this->staff)
        ->post('/categories', ['name' => 'Supplies', 'is_active' => true])
        ->assertSessionHasErrors('name');

    $this->actingAs($this->staff)
        ->put("/categories/{$existing->id}", ['name' => 'Supplies', 'description' => 'Pens and paper', 'is_active' => false])
        ->assertSessionHasNoErrors();

    expect($existing->refresh()->description)->toBe('Pens and paper')
        ->and($existing->is_active)->toBeFalse();
});

test('staff can delete a category', function () {
    $category = Category::factory()->create();

    $this->actingAs($this->staff)
        ->delete("/categories/{$category->id}")
        ->assertSessionHasNoErrors();

    expect(Category::count())->toBe(0);
});

test('the active scope leaves out inactive categories', function () {
    Category::factory()->create();
    Category::factory()->inactive()->create();

    expect(Category::active()->count())->toBe(1);
});
