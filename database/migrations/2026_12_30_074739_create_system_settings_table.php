<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Every adjustable value of the app, one row each.
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('value_type', 10);
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // The theme color lived in app_settings until now. Move it, then drop the old table.
        if (Schema::hasTable('app_settings')) {
            $now = now();

            foreach (DB::table('app_settings')->get(['key', 'value']) as $row) {
                DB::table('system_settings')->insert([
                    'key' => $row->key,
                    'value' => $row->value,
                    'value_type' => 'string',
                    'description' => $row->key === 'theme_color' ? 'Color of buttons and the selected menu item, for everyone' : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            Schema::drop('app_settings');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamps();
        });

        $theme = DB::table('system_settings')->where('key', 'theme_color')->value('value');

        if (is_string($theme)) {
            DB::table('app_settings')->insert([
                'key' => 'theme_color',
                'value' => $theme,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::dropIfExists('system_settings');
    }
};
