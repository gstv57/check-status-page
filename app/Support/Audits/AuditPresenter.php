<?php

namespace App\Support\Audits;

use App\Models\Entity;
use App\Models\Monitor;
use App\Models\System;
use App\Models\SystemRoute;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;
use UnitEnum;

class AuditPresenter
{
    /**
     * Get the supported audit event labels.
     *
     * @return array<string, string>
     */
    public static function eventLabels(): array
    {
        return [
            'created' => 'Criação',
            'updated' => 'Atualização',
            'deleted' => 'Arquivamento',
            'restored' => 'Restauração',
            'force_deleted' => 'Exclusão permanente',
            'routes_imported' => 'Importação de rotas',
            'routes_synced' => 'Escopo de rotas',
        ];
    }

    /**
     * Get the supported event badge colors.
     */
    public static function eventColor(string $event): string
    {
        return match ($event) {
            'created' => 'emerald',
            'updated' => 'sky',
            'deleted' => 'amber',
            'restored' => 'lime',
            'force_deleted' => 'red',
            'routes_imported' => 'violet',
            'routes_synced' => 'indigo',
            default => 'zinc',
        };
    }

    /**
     * Resolve the human-readable label for an audit event.
     */
    public static function eventLabel(string $event): string
    {
        return self::eventLabels()[$event]
            ?? Str::of($event)->replace('_', ' ')->headline()->value();
    }

    /**
     * Get the supported auditable type labels.
     *
     * @return array<string, string>
     */
    public static function auditableTypeLabels(): array
    {
        return [
            System::class => 'Sistema',
            SystemRoute::class => 'Rota',
            Entity::class => 'Entidade',
            Monitor::class => 'Monitor',
            User::class => 'Usuário',
        ];
    }

    /**
     * Resolve the human-readable label for an auditable type.
     */
    public static function auditableTypeLabel(?string $type): string
    {
        if (! $type) {
            return 'Registro';
        }

        return self::auditableTypeLabels()[$type]
            ?? Str::headline(class_basename($type));
    }

    /**
     * Resolve the human-readable label for the audited record.
     */
    public static function auditableLabel(Audit $audit): string
    {
        $auditable = $audit->auditable;

        if ($auditable instanceof System || $auditable instanceof Entity || $auditable instanceof Monitor) {
            return $auditable->name;
        }

        if ($auditable instanceof SystemRoute) {
            return $auditable->name;
        }

        if ($auditable instanceof User) {
            return $auditable->name;
        }

        $payload = collect([$audit->new_values, $audit->old_values])
            ->filter(fn (mixed $values): bool => is_array($values) && $values !== [])
            ->map(fn (array $values): ?string => self::extractLabelFromPayload($values))
            ->filter()
            ->first();

        return $payload ?? '#'.$audit->auditable_id;
    }

    /**
     * Build a summarized change list for UI rendering.
     *
     * @return array<int, array{attribute: string, old: string, new: string}>
     */
    public static function changeSummaries(Audit $audit, int $limit = 5): array
    {
        return collect($audit->getModified())
            ->take($limit)
            ->map(function (array $change, string $attribute): array {
                return [
                    'attribute' => self::attributeLabel($attribute),
                    'old' => self::stringify($change['old'] ?? null),
                    'new' => self::stringify($change['new'] ?? null),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Resolve the amount of modified attributes in an audit entry.
     */
    public static function modifiedCount(Audit $audit): int
    {
        return count($audit->getModified());
    }

    /**
     * Render a human-readable attribute label.
     */
    public static function attributeLabel(string $attribute): string
    {
        return match ($attribute) {
            'name' => 'Nome',
            'email' => 'E-mail',
            'url' => 'URL base',
            'path' => 'Path',
            'entity_id' => 'Entidade',
            'system_id' => 'Sistema',
            'local_base_url' => 'Base local',
            'schedule_type' => 'Agendamento',
            'interval_minutes' => 'Intervalo (min)',
            'timeout_seconds' => 'Timeout (s)',
            'request_delay_ms' => 'Intervalo entre requisições (ms)',
            'expected_status_from' => 'Status esperado de',
            'expected_status_to' => 'Status esperado até',
            'is_active' => 'Ativo',
            'selected_routes' => 'Rotas selecionadas',
            'file_name' => 'Arquivo',
            'file_size_bytes' => 'Tamanho do arquivo (bytes)',
            'routes_in_file' => 'Rotas no arquivo',
            'routes_in_catalog' => 'Rotas ativas no catálogo',
            'new_routes_count' => 'Rotas novas',
            'updated_routes_count' => 'Rotas atualizadas',
            'unchanged_routes_count' => 'Rotas sem alteração',
            'system_name' => 'Sistema',
            default => Str::of($attribute)->replace('_', ' ')->headline()->value(),
        };
    }

    /**
     * Render any audit value as concise text.
     */
    public static function stringify(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y H:i:s');
        }

        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if (is_bool($value)) {
            return $value ? 'Sim' : 'Não';
        }

        if ($value === null || $value === '') {
            return 'vazio';
        }

        if (is_array($value)) {
            return self::stringifyArray($value);
        }

        return Str::limit((string) $value, 180);
    }

    /**
     * Render array-like audit values without noisy JSON dumps.
     */
    protected static function stringifyArray(array $value): string
    {
        if ($value === []) {
            return 'nenhum';
        }

        if (array_is_list($value)) {
            return Str::limit(
                Collection::make($value)
                    ->map(fn (mixed $item): string => is_array($item)
                        ? (string) ($item['name'] ?? $item['path'] ?? json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                        : self::stringify($item))
                    ->implode(', '),
                180,
            );
        }

        return Str::limit(
            Collection::make($value)
                ->map(fn (mixed $item, string $key): string => self::attributeLabel($key).': '.self::stringify($item))
                ->implode(' | '),
            180,
        );
    }

    /**
     * Try to recover a subject label from custom audit payloads.
     */
    protected static function extractLabelFromPayload(array $payload): ?string
    {
        foreach (['name', 'email', 'system_name', 'monitor_name'] as $key) {
            if (isset($payload[$key]) && is_string($payload[$key]) && $payload[$key] !== '') {
                return $payload[$key];
            }
        }

        return null;
    }
}
