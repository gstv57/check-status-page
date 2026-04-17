<?php

namespace Database\Seeders;

use App\Models\System;
use Illuminate\Database\Seeder;

class SystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        System::query()->updateOrCreate(
            ['name' => 'Portal Executivo'],
            ['name' => 'Portal Executivo'],
        );
    }
}
