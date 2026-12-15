<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * A few example rows so the Categories page isn't empty on a new install.
     */
    public function run(): void
    {
        foreach (['Supplies', 'Equipment', 'Services'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        Category::firstOrCreate(['name' => 'Archived'], ['is_active' => false]);
    }
}
