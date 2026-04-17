<?php

namespace App\Notifications;

use App\Enums\MonitorRunStatus;
use App\Models\MonitorRun;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MonitorRunAlertNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public MonitorRun $run) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the database representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $monitor = $this->run->monitor;
        $entity = $monitor->entity;
        $system = $entity->system;
        $status = $this->run->status;

        return [
            'run_id' => $this->run->id,
            'monitor_id' => $monitor->id,
            'monitor_name' => $monitor->name,
            'entity_id' => $entity->id,
            'entity_name' => $entity->name,
            'system_id' => $system->id,
            'system_name' => $system->name,
            'status' => $status->value,
            'status_label' => $status->label(),
            'success_count' => $this->run->success_count,
            'failure_count' => $this->run->failure_count,
            'total_routes' => $this->run->total_routes,
            'started_at' => $this->run->started_at?->toIso8601String(),
            'finished_at' => $this->run->finished_at?->toIso8601String(),
            'message' => match ($status) {
                MonitorRunStatus::Failed => sprintf(
                    'O monitor %s falhou completamente em %s.',
                    $monitor->name,
                    $entity->name,
                ),
                default => sprintf(
                    'O monitor %s terminou com falhas parciais em %s.',
                    $monitor->name,
                    $entity->name,
                ),
            },
            'monitor_run_url' => route('monitor-runs.show', ['monitorRun' => $this->run->id]),
        ];
    }
}
