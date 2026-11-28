<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('categories')->insertOrIgnore([
            [
                'name'       => 'Alimentation',
                'slug'       => 'alimentation',
                'icon'       => '🛒',
                'color'      => '#4CAF50',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name'       => 'Transport',
                'slug'       => 'transport',
                'icon'       => '🚌',
                'color'      => '#2196F3',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name'       => 'Santé',
                'slug'       => 'sante',
                'icon'       => '💊',
                'color'      => '#E91E63',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name'       => 'Loisirs',
                'slug'       => 'loisirs',
                'icon'       => '🎮',
                'color'      => '#9C27B0',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name'       => 'Éducation',
                'slug'       => 'education',
                'icon'       => '📚',
                'color'      => '#FF9800',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name'       => 'Autre',
                'slug'       => 'autre',
                'icon'       => '📦',
                'color'      => '#607D8B',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
