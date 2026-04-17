<?php

namespace App\Jobs;

use App\Models\MonitorResult;
use GuzzleHttp\TransferStats;
use Illuminate\Support\Facades\Bus;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class CheckMonitorRouteJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $monitorRunId,
        public readonly int $systemRouteId,
        public readonly string $routeName,
        public readonly string $path,
        public readonly string $baseUrl,
        public readonly int $timeoutSeconds,
        public readonly int $expectedStatusFrom,
        public readonly int $expectedStatusTo,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $startedAt = now();
        $effectiveUrl = null;
        $responseTimeMs = null;
        $fullUrl = $this->buildUrl($this->baseUrl, $this->path);

        try {
            $response = Http::accept('*/*')
                ->timeout($this->timeoutSeconds)
                ->connectTimeout(min($this->timeoutSeconds, 10))
                ->withOptions([
                    'on_stats' => function (TransferStats $stats) use (&$effectiveUrl, &$responseTimeMs): void {
                        $effectiveUrl = $stats->getEffectiveUri()?->__toString();
                        $responseTimeMs = (int) round($stats->getTransferTime() * 1000);
                    },
                ])
                ->get($fullUrl);

            $responseTimeMs ??= (int) $startedAt->diffInMilliseconds(now());

            $isSuccess = $response->status() >= $this->expectedStatusFrom
                && $response->status() <= $this->expectedStatusTo;

            $result = MonitorResult::query()->create([
                'monitor_run_id' => $this->monitorRunId,
                'system_route_id' => $this->systemRouteId,
                'route_name' => $this->routeName,
                'path' => $this->path,
                'full_url' => $fullUrl,
                'status_code' => $response->status(),
                'response_time_ms' => $responseTimeMs,
                'is_success' => $isSuccess,
                'started_at' => $startedAt,
                'finished_at' => now(),
                'final_url' => $effectiveUrl ?: $fullUrl,
            ]);

            if (! $isSuccess) {
                CaptureScreenshotJob::dispatch($result->id, $effectiveUrl ?: $fullUrl);
            }
        } catch (ConnectionException $exception) {
            $this->storeFailureResult(
                startedAt: $startedAt,
                fullUrl: $fullUrl,
                effectiveUrl: $effectiveUrl,
                responseTimeMs: $responseTimeMs,
                errorType: $this->detectConnectionErrorType($exception),
                errorMessage: $exception->getMessage(),
            );
        } catch (Throwable $exception) {
            $this->storeFailureResult(
                startedAt: $startedAt,
                fullUrl: $fullUrl,
                effectiveUrl: $effectiveUrl,
                responseTimeMs: $responseTimeMs,
                errorType: 'unexpected_error',
                errorMessage: $exception->getMessage(),
            );
        }
    }

    /**
     * Persist a failed route check result.
     */
    protected function storeFailureResult(
        $startedAt,
        string $fullUrl,
        ?string $effectiveUrl,
        ?int $responseTimeMs,
        string $errorType,
        string $errorMessage,
    ): void {
        $result = MonitorResult::query()->create([
            'monitor_run_id' => $this->monitorRunId,
            'system_route_id' => $this->systemRouteId,
            'route_name' => $this->routeName,
            'path' => $this->path,
            'full_url' => $fullUrl,
            'status_code' => null,
            'response_time_ms' => $responseTimeMs ?? (int) $startedAt->diffInMilliseconds(now()),
            'is_success' => false,
            'started_at' => $startedAt,
            'finished_at' => now(),
            'final_url' => $effectiveUrl,
            'error_type' => $errorType,
            'error_message' => Str::limit($errorMessage, 3000, ''),
        ]);

        CaptureScreenshotJob::dispatch($result->id, $fullUrl);
    }

    /**
     * Build the full URL from base URL and route path.
     */
    protected function buildUrl(string $baseUrl, string $path): string
    {
        $normalizedBaseUrl = rtrim($baseUrl, '/');
        $normalizedPath = trim($path);

        if ($normalizedPath === '' || $normalizedPath === '/') {
            return $normalizedBaseUrl.'/';
        }

        return $normalizedBaseUrl.'/'.ltrim($normalizedPath, '/');
    }

    /**
     * Detect a friendlier connection error type.
     */
    protected function detectConnectionErrorType(ConnectionException $exception): string
    {
        $message = Str::lower($exception->getMessage());

        return match (true) {
            str_contains($message, 'timed out') => 'timeout',
            str_contains($message, 'could not resolve host') => 'dns_error',
            str_contains($message, 'ssl') => 'ssl_error',
            default => 'connection_failed',
        };
    }
}
