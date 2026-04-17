<?php

namespace Database\Seeders;

use App\Models\Entity;
use App\Models\System;
use Illuminate\Database\Seeder;

class EntitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $system = System::query()->firstOrCreate([
            'name' => 'Portal Executivo',
        ]);

        Entity::query()->updateOrCreate(
            [
                'system_id' => $system->id,
                'name' => 'Prefeitura de Sorocaba',
            ],
            [
                'url' => 'https://www.sorocaba.sp.gov.br',
            ],
        );
    }
}
