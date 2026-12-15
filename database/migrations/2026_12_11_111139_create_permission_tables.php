<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/*
 * Published from spatie/laravel-permission, then changed so Larastan (level max) can check it:
 * every name read from config/permission.php is read once, as a string, with the package default.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $teams = (bool) config('permission.teams');
        $testing = (bool) config('permission.testing'); // permission.testing is a fix for sqlite testing

        $permissionsTable = $this->configString('permission.table_names.permissions', 'permissions');
        $rolesTable = $this->configString('permission.table_names.roles', 'roles');
        $modelHasPermissionsTable = $this->configString('permission.table_names.model_has_permissions', 'model_has_permissions');
        $modelHasRolesTable = $this->configString('permission.table_names.model_has_roles', 'model_has_roles');
        $roleHasPermissionsTable = $this->configString('permission.table_names.role_has_permissions', 'role_has_permissions');

        $pivotRole = $this->configString('permission.column_names.role_pivot_key', 'role_id');
        $pivotPermission = $this->configString('permission.column_names.permission_pivot_key', 'permission_id');
        $modelMorphKey = $this->configString('permission.column_names.model_morph_key', 'model_id');
        $teamForeignKey = $this->configString('permission.column_names.team_foreign_key', '');

        throw_if(($teams || $testing) && $teamForeignKey === '', 'Error: team_foreign_key on config/permission.php not loaded. Run [php artisan config:clear] and try again.');

        /**
         * See `docs/prerequisites.md` for suggested lengths on 'name' and 'guard_name' if "1071 Specified key was too long" errors are encountered.
         */
        Schema::create($permissionsTable, static function (Blueprint $table) {
            $table->id(); // permission id
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        /**
         * See `docs/prerequisites.md` for suggested lengths on 'name' and 'guard_name' if "1071 Specified key was too long" errors are encountered.
         */
        Schema::create($rolesTable, static function (Blueprint $table) use ($teams, $testing, $teamForeignKey) {
            $table->id(); // role id
            if ($teams || $testing) {
                $table->unsignedBigInteger($teamForeignKey)->nullable();
                $table->index($teamForeignKey, 'roles_team_foreign_key_index');
            }
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            if ($teams || $testing) {
                $table->unique([$teamForeignKey, 'name', 'guard_name']);
            } else {
                $table->unique(['name', 'guard_name']);
            }
        });

        Schema::create($modelHasPermissionsTable, static function (Blueprint $table) use ($permissionsTable, $pivotPermission, $modelMorphKey, $teams, $teamForeignKey) {
            $table->unsignedBigInteger($pivotPermission);

            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type'], 'model_has_permissions_model_id_model_type_index');

            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($permissionsTable)
                ->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($teamForeignKey);
                $table->index($teamForeignKey, 'model_has_permissions_team_foreign_key_index');

                $table->primary([$teamForeignKey, $pivotPermission, $modelMorphKey, 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            } else {
                $table->primary([$pivotPermission, $modelMorphKey, 'model_type'],
                    'model_has_permissions_permission_model_type_primary');
            }
        });

        Schema::create($modelHasRolesTable, static function (Blueprint $table) use ($rolesTable, $pivotRole, $modelMorphKey, $teams, $teamForeignKey) {
            $table->unsignedBigInteger($pivotRole);

            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type'], 'model_has_roles_model_id_model_type_index');

            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($rolesTable)
                ->cascadeOnDelete();
            if ($teams) {
                $table->unsignedBigInteger($teamForeignKey);
                $table->index($teamForeignKey, 'model_has_roles_team_foreign_key_index');

                $table->primary([$teamForeignKey, $pivotRole, $modelMorphKey, 'model_type'],
                    'model_has_roles_role_model_type_primary');
            } else {
                $table->primary([$pivotRole, $modelMorphKey, 'model_type'],
                    'model_has_roles_role_model_type_primary');
            }
        });

        Schema::create($roleHasPermissionsTable, static function (Blueprint $table) use ($permissionsTable, $rolesTable, $pivotRole, $pivotPermission) {
            $table->unsignedBigInteger($pivotPermission);
            $table->unsignedBigInteger($pivotRole);

            $table->foreign($pivotPermission)
                ->references('id') // permission id
                ->on($permissionsTable)
                ->cascadeOnDelete();

            $table->foreign($pivotRole)
                ->references('id') // role id
                ->on($rolesTable)
                ->cascadeOnDelete();

            $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
        });

        $cacheStore = $this->configString('permission.cache.store', 'default');

        Cache::store($cacheStore !== 'default' ? $cacheStore : null)
            ->forget($this->configString('permission.cache.key', 'spatie.permission.cache'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists($this->configString('permission.table_names.role_has_permissions', 'role_has_permissions'));
        Schema::dropIfExists($this->configString('permission.table_names.model_has_roles', 'model_has_roles'));
        Schema::dropIfExists($this->configString('permission.table_names.model_has_permissions', 'model_has_permissions'));
        Schema::dropIfExists($this->configString('permission.table_names.roles', 'roles'));
        Schema::dropIfExists($this->configString('permission.table_names.permissions', 'permissions'));
    }

    /**
     * A name from config/permission.php, or the package default when it is empty (e.g. role_pivot_key is null).
     */
    private function configString(string $key, string $default): string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : $default;
    }
};
