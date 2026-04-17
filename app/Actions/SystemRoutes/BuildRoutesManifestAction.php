<?php

namespace App\Actions\SystemRoutes;

use App\Models\SystemRoute;
use Illuminate\Support\Collection;

class BuildRoutesManifestAction
{
    /**
     * Build a JSON-compatible manifest payload from the given routes.
     *
     * @param  iterable<int, SystemRoute|array{name: string, path: string}>  $routes
     * @return array<int, array{name: string, path: string}>
     */
    public function __invoke(iterable $routes): array
    {
        return Collection::make($routes)
            ->map(function (SystemRoute|array $route): array {
                if ($route instanceof SystemRoute) {
                    return [
                        'name' => $route->name,
                        'path' => $route->path,
                    ];
                }

                return [
                    'name' => $route['name'],
                    'path' => $route['path'],
                ];
            })
            ->values()
            ->all();
    }
}
