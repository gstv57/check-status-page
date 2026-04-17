<?php

namespace App\Livewire\SystemRoutes;

use App\Actions\Audits\RecordCustomAuditAction;
use App\Actions\SystemRoutes\ParseRoutesManifestAction;
use App\Livewire\Support\BaseModal;
use App\Models\System;
use App\Models\SystemRoute;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ImportModal extends BaseModal
{
    use WithFileUploads;

    public string $contextSystemId = '';

    public string $systemName = '';

    public string $fileName = '';

    public string $inspectionMessage = '';

    public string $inspectionStatus = '';

    public int $newRoutesCount = 0;

    public int $updatedRoutesCount = 0;

    public int $unchangedRoutesCount = 0;

    /** @var TemporaryUploadedFile|null */
    public $manifest = null;

    /**
     * @var array<int, array{name: string, path: string}>
     */
    public array $inspectedRoutes = [];

    protected ParseRoutesManifestAction $parseRoutesManifest;

    protected RecordCustomAuditAction $recordCustomAudit;

    /**
     * Bootstrap the modal dependencies.
     */
    public function boot(
        ParseRoutesManifestAction $parseRoutesManifest,
        RecordCustomAuditAction $recordCustomAudit,
    ): void
    {
        $this->parseRoutesManifest = $parseRoutesManifest;
        $this->recordCustomAudit = $recordCustomAudit;
    }

    /**
     * Open the import modal for the selected system.
     */
    #[On('system-routes.import-modal.open')]
    public function open(int $systemId): void
    {
        $this->authorize('import', SystemRoute::class);

        $this->resetModal();

        $system = System::query()->findOrFail($systemId);

        $this->contextSystemId = (string) $system->id;
        $this->systemName = $system->name;
        $this->show = true;
    }

    /**
     * Clear the current inspection whenever a new file is selected.
     */
    public function updatedManifest(): void
    {
        $this->resetValidation();
        $this->resetInspection();
        $this->fileName = $this->manifest?->getClientOriginalName() ?? '';
    }

    /**
     * Inspect the selected JSON file before importing it.
     */
    public function inspect(): void
    {
        $this->authorize('import', SystemRoute::class);

        $validated = $this->validate([
            'manifest' => ['required', 'file', 'extensions:json', 'max:1024'],
        ]);

        $this->resetInspection();
        $this->fileName = $this->manifest?->getClientOriginalName() ?? '';

        $contents = file_get_contents($validated['manifest']->getRealPath());

        if ($contents === false) {
            $this->markInspectionAsInvalid('Não foi possível ler o arquivo enviado.');

            return;
        }

        try {
            $routes = ($this->parseRoutesManifest)($contents);
        } catch (\RuntimeException $exception) {
            $this->markInspectionAsInvalid($exception->getMessage());

            return;
        }

        $this->inspectedRoutes = $routes;

        [
            'new' => $this->newRoutesCount,
            'updated' => $this->updatedRoutesCount,
            'unchanged' => $this->unchangedRoutesCount,
        ] = $this->summarizeRoutes($routes);

        $this->inspectionStatus = 'valid';
        $this->inspectionMessage = sprintf(
            'JSON válido. %d rota(s) prontas para importar: %d nova(s), %d atualizada(s) e %d sem alteração.',
            count($routes),
            $this->newRoutesCount,
            $this->updatedRoutesCount,
            $this->unchangedRoutesCount,
        );
    }

    /**
     * Persist the inspected routes for the current system.
     */
    public function import(): void
    {
        $this->authorize('import', SystemRoute::class);

        if ($this->inspectionStatus !== 'valid' || $this->inspectedRoutes === []) {
            $this->addError('manifest', 'Inspecione um arquivo JSON antes de salvar.');

            return;
        }

        [
            'new' => $this->newRoutesCount,
            'updated' => $this->updatedRoutesCount,
            'unchanged' => $this->unchangedRoutesCount,
        ] = $this->summarizeRoutes($this->inspectedRoutes);

        $system = System::query()->findOrFail((int) $this->contextSystemId);
        $timestamp = now();
        $routesInCatalogBefore = SystemRoute::query()
            ->where('system_id', $system->id)
            ->count();

        $payload = collect($this->inspectedRoutes)
            ->map(fn (array $route): array => [
                'system_id' => (int) $this->contextSystemId,
                'name' => $route['name'],
                'path' => $route['path'],
                'deleted_at' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])
            ->all();

        DB::transaction(function () use ($payload, $system, $routesInCatalogBefore): void {
            SystemRoute::query()->upsert(
                $payload,
                ['system_id', 'name'],
                ['path', 'deleted_at', 'updated_at'],
            );

            ($this->recordCustomAudit)(
                $system,
                'routes_imported',
                [
                    'system_name' => $system->name,
                    'routes_in_catalog' => $routesInCatalogBefore,
                ],
                [
                    'system_name' => $system->name,
                    'file_name' => $this->fileName,
                    'file_size_bytes' => (int) ($this->manifest?->getSize() ?? 0),
                    'routes_in_file' => count($this->inspectedRoutes),
                    'routes_in_catalog' => SystemRoute::query()
                        ->where('system_id', $system->id)
                        ->count(),
                    'new_routes_count' => $this->newRoutesCount,
                    'updated_routes_count' => $this->updatedRoutesCount,
                    'unchanged_routes_count' => $this->unchangedRoutesCount,
                ],
            );
        });

        $this->dispatchSuccess(
            'system-routes.saved',
            Index::class,
            $this->successMessage(),
        );
    }

    /**
     * Reset resource-specific modal state.
     */
    protected function resetModalState(): void
    {
        $this->contextSystemId = '';
        $this->systemName = '';
        $this->manifest = null;
        $this->fileName = '';
        $this->resetInspection();
    }

    /**
     * Reset the current inspection state.
     */
    protected function resetInspection(): void
    {
        $this->inspectionMessage = '';
        $this->inspectionStatus = '';
        $this->inspectedRoutes = [];
        $this->newRoutesCount = 0;
        $this->updatedRoutesCount = 0;
        $this->unchangedRoutesCount = 0;
    }

    /**
     * Mark the current inspection as invalid.
     */
    protected function markInspectionAsInvalid(string $message): void
    {
        $this->inspectionStatus = 'invalid';
        $this->inspectionMessage = $message;
        $this->inspectedRoutes = [];
        $this->newRoutesCount = 0;
        $this->updatedRoutesCount = 0;
        $this->unchangedRoutesCount = 0;
    }

    /**
     * Summarize how the inspected routes affect the current system.
     *
     * @param  array<int, array{name: string, path: string}>  $routes
     * @return array{new: int, updated: int, unchanged: int}
     */
    protected function summarizeRoutes(array $routes): array
    {
        $existingRoutes = SystemRoute::query()
            ->withTrashed()
            ->where('system_id', (int) $this->contextSystemId)
            ->get(['name', 'path'])
            ->keyBy('name');

        return collect($routes)->reduce(function (array $summary, array $route) use ($existingRoutes): array {
            $existingRoute = $existingRoutes->get($route['name']);

            if ($existingRoute === null) {
                $summary['new']++;

                return $summary;
            }

            if ($existingRoute->path !== $route['path']) {
                $summary['updated']++;

                return $summary;
            }

            $summary['unchanged']++;

            return $summary;
        }, [
            'new' => 0,
            'updated' => 0,
            'unchanged' => 0,
        ]);
    }

    /**
     * Build the success toast message.
     */
    protected function successMessage(): string
    {
        return sprintf(
            'Importação concluída: %d nova(s), %d atualizada(s) e %d sem alteração.',
            $this->newRoutesCount,
            $this->updatedRoutesCount,
            $this->unchangedRoutesCount,
        );
    }

    public function render(): View
    {
        return view('livewire.system-routes.import-modal');
    }
}
