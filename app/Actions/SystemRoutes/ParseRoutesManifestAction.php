<?php

namespace App\Actions\SystemRoutes;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use JsonException;
use RuntimeException;

class ParseRoutesManifestAction
{
    /**
     * Parse a JSON manifest and return validated routes.
     *
     * @return array<int, array{name: string, path: string}>
     */
    public function __invoke(string $contents): array
    {
        if (trim($contents) === '') {
            throw new RuntimeException('O arquivo JSON está vazio.');
        }

        try {
            $routes = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Não foi possível interpretar o JSON informado.', previous: $exception);
        }

        if (! is_array($routes) || ! array_is_list($routes)) {
            throw new RuntimeException('O JSON deve conter uma lista de rotas.');
        }

        if ($routes === []) {
            throw new RuntimeException('O JSON não possui rotas para importar.');
        }

        $validatedRoutes = collect($routes)
            ->map(fn (mixed $route, int $index): array => $this->validateRoute($route, $index))
            ->values();

        $this->ensureUniqueNames($validatedRoutes);

        return $validatedRoutes->all();
    }

    /**
     * Validate and normalize a single route entry.
     *
     * @param  mixed  $route
     * @return array{name: string, path: string}
     */
    protected function validateRoute(mixed $route, int $index): array
    {
        if (! is_array($route)) {
            throw new RuntimeException(sprintf('A rota na posição %d é inválida.', $index + 1));
        }

        $validated = Validator::make([
            'name' => trim((string) ($route['name'] ?? '')),
            'path' => $this->normalizePath((string) ($route['path'] ?? '')),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'path' => ['required', 'string', 'max:2048', 'starts_with:/'],
        ])->validate();

        return [
            'name' => $validated['name'],
            'path' => $validated['path'],
        ];
    }

    /**
     * Ensure the manifest does not contain duplicate route names.
     *
     * @param  Collection<int, array{name: string, path: string}>  $routes
     */
    protected function ensureUniqueNames(Collection $routes): void
    {
        $duplicates = $routes
            ->countBy('name')
            ->filter(fn (int $count): bool => $count > 1)
            ->keys()
            ->values();

        if ($duplicates->isEmpty()) {
            return;
        }

        $label = $duplicates->take(5)->implode(', ');

        if ($duplicates->count() > 5) {
            $label .= ', ...';
        }

        throw new RuntimeException("O JSON possui nomes de rota duplicados: {$label}.");
    }

    /**
     * Normalize the imported path.
     */
    protected function normalizePath(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return '';
        }

        if ($path === '/') {
            return '/';
        }

        return '/'.ltrim($path, '/');
    }
}
