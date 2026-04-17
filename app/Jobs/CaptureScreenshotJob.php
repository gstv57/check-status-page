<?php

namespace App\Jobs;

use App\Models\MonitorResult;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CaptureScreenshotJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 35;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $monitorResultId,
        public readonly string $url,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $result = MonitorResult::query()->find($this->monitorResultId);

        if (! $result) {
            return;
        }

        $path = sprintf('screenshots/%d/%s.jpg', $result->monitor_run_id, Str::uuid());

        try {
            $host = config('monitoring.browsershot.host', 'chrome');
            $port = config('monitoring.browsershot.port', 3000);

            $response = Http::timeout(30)
                ->post("http://{$host}:{$port}/screenshot", [
                    'url' => $this->url,
                    'options' => ['type' => 'jpeg', 'quality' => 80],
                    'viewport' => ['width' => 1280, 'height' => 720],
                    'gotoOptions' => ['waitUntil' => 'networkidle0', 'timeout' => 20000],
                ]);

            if (! $response->successful()) {
                return;
            }

            Storage::disk('public')->makeDirectory(dirname($path));
            Storage::disk('public')->put($path, $response->body());

            $result->update(['screenshot_path' => $path]);
        } catch (Throwable) {
            // Screenshot is best-effort — silently ignore failures
        }
    }
}
