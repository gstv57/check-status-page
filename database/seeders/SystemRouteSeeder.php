<?php

namespace Database\Seeders;

use App\Actions\SystemRoutes\ParseRoutesManifestAction;
use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Database\Seeder;
use RuntimeException;

class SystemRouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(ParseRoutesManifestAction $parseRoutesManifest): void
    {
        $system = System::query()->firstOrCreate([
            'name' => 'Portal Executivo',
        ]);

        $timestamp = now();

        $routes = collect($parseRoutesManifest($this->manifestContents()))
            ->map(function (array $route) use ($system, $timestamp): array {
                return [
                    'system_id' => $system->id,
                    'name' => $route['name'],
                    'path' => $route['path'],
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            })
            ->all();

        SystemRoute::query()->upsert(
            $routes,
            ['system_id', 'name'],
            ['path', 'updated_at'],
        );
    }

    /**
     * Load the executive portal routes from the JSON manifest.
     */
    protected function manifestContents(): string
    {
        $manifestPath = base_path('rotas.json');

        if (! is_file($manifestPath)) {
            throw new RuntimeException('O arquivo rotas.json não foi encontrado na raiz do projeto.');
        }

        $contents = file_get_contents($manifestPath);

        if ($contents === false) {
            throw new RuntimeException('Não foi possível ler o arquivo rotas.json.');
        }

        return $contents;
    }
}
