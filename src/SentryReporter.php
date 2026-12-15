<?php

namespace VeezDelivery;

/**
 * Lightweight zero-dependency Sentry Envelope reporter for the VeezDelivery PHP SDK.
 * Supports Errors, Structured Logs, Distributed Traces, Application Metrics, and optional Excimer Profiles.
 * Opt-in only; never transmits API keys or customer PII.
 */
class SentryReporter {
    public const DEFAULT_DSN = 'https://8847bd972b7741d5dd20ff4a1eb7ba33@o4512495924543488.ingest.us.sentry.io/4512498857017344';

    private const SEVERITY_MAP = [
        'trace' => 1,
        'debug' => 5,
        'info'  => 9,
        'warn'  => 13,
        'error' => 17,
        'fatal' => 21,
    ];

    private bool $enabled;
    private string $dsn;
    private string $environment;
    private string $release;

    public function __construct(
        bool $enabled = false,
        ?string $dsn = null,
        string $environment = 'production',
        string $release = 'veezdelivery-sdk-php@1.1.0'
    ) {
        $this->enabled = $enabled;
        $this->dsn = $dsn ?: self::DEFAULT_DSN;
        $this->environment = $environment;
        $this->release = $release;
    }

    private function formatAttributes(array $attrs): array {
        $out = [];
        foreach ($attrs as $k => $v) {
            if ($v === null) continue;
            if (is_bool($v)) $out[$k] = ['value' => $v, 'type' => 'boolean'];
            elseif (is_int($v)) $out[$k] = ['value' => $v, 'type' => 'integer'];
            elseif (is_float($v)) $out[$k] = ['value' => $v, 'type' => 'double'];
            else $out[$k] = ['value' => (string) $v, 'type' => 'string'];
        }
        return $out;
    }

    private function sendEnvelope(array $items, ?string $eventId = null, ?string $traceId = null): void {
        if (!$this->enabled || !function_exists('curl_init')) {
            return;
        }
        $parsed = parse_url($this->dsn);
        if (empty($parsed['host']) || empty($parsed['user']) || empty($parsed['path'])) {
            return;
        }
        $projectId = ltrim($parsed['path'], '/');
        $scheme = $parsed['scheme'] ?? 'https';
        $endpoint = "{$scheme}://{$parsed['host']}/api/{$projectId}/envelope/";

        $envHeader = [
            'dsn' => $this->dsn,
            'sent_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'sdk' => ['name' => 'veezdelivery.sdk.php', 'version' => '1.1.0'],
        ];
        if ($eventId) $envHeader['event_id'] = $eventId;
        if ($traceId) {
            $envHeader['trace'] = [
                'trace_id' => $traceId,
                'public_key' => $parsed['user'],
                'release' => $this->release,
                'environment' => $this->environment,
            ];
        }

        $lines = [json_encode($envHeader)];
        foreach ($items as $item) {
            $lines[] = json_encode($item['header']);
            $lines[] = json_encode($item['body']);
        }

        try {
            $ch = curl_init($endpoint);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, implode("\n", $lines));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-sentry-envelope',
                "X-Sentry-Auth: Sentry sentry_version=7, sentry_key={$parsed['user']}, sentry_client=veezdelivery-sdk-php/1.1.0",
            ]);
            curl_exec($ch);
            curl_close($ch);
        } catch (\Throwable $e) {
            // Never interrupt host application
        }
    }

    public function startTransaction(string $name, string $op = 'http.client'): array {
        $traceId = bin2hex(random_bytes(16));
        $spanId = bin2hex(random_bytes(8));
        $profiler = null;
        if ($this->enabled && extension_loaded('excimer') && class_exists('\ExcimerProfiler')) {
            try {
                $profiler = new \ExcimerProfiler();
                $profiler->setPeriod(0.01);
                $profiler->setEventType(EXCIMER_REAL);
                $profiler->start();
            } catch (\Throwable $e) {
                $profiler = null;
            }
        }
        return [
            'name' => $name,
            'op' => $op,
            'trace_id' => $traceId,
            'span_id' => $spanId,
            'start_ts' => microtime(true),
            'sentry_trace' => "{$traceId}-{$spanId}-1",
            'profiler' => $profiler,
        ];
    }

    public function finishTransaction(array $tx, string $status = 'ok', array $tags = [], array $data = []): void {
        if (!$this->enabled || empty($tx['trace_id'])) {
            return;
        }
        $endTs = microtime(true);
        $startTs = (float) ($tx['start_ts'] ?? $endTs);
        $durationMs = round(max(0, ($endTs - $startTs) * 1000), 2);
        $eventId = bin2hex(random_bytes(16));

        $transaction = [
            'event_id' => $eventId,
            'type' => 'transaction',
            'transaction' => $tx['name'],
            'start_timestamp' => $startTs,
            'timestamp' => $endTs,
            'platform' => 'php',
            'environment' => $this->environment,
            'release' => $this->release,
            'sdk' => ['name' => 'veezdelivery.sdk.php', 'version' => '1.1.0'],
            'contexts' => [
                'trace' => [
                    'trace_id' => $tx['trace_id'],
                    'span_id' => $tx['span_id'],
                    'op' => $tx['op'],
                    'status' => $status,
                    'data' => $data,
                ],
            ],
            'spans' => [],
            'tags' => array_merge(['php_version' => PHP_VERSION], $tags),
            'measurements' => [
                'duration_ms' => ['value' => $durationMs, 'unit' => 'millisecond'],
            ],
        ];

        $metricAttrs = $this->formatAttributes(array_merge([
            'sentry.environment' => $this->environment,
            'sentry.release' => $this->release,
            'op' => $tx['op'],
            'status' => $status,
        ], $tags));

        $this->sendEnvelope([
            ['header' => ['type' => 'transaction'], 'body' => $transaction],
            [
                'header' => [
                    'type' => 'trace_metric',
                    'item_count' => 2,
                    'content_type' => 'application/vnd.sentry.items.trace-metric+json',
                ],
                'body' => [
                    'items' => [
                        [
                            'timestamp' => $endTs,
                            'trace_id' => $tx['trace_id'],
                            'span_id' => $tx['span_id'],
                            'name' => 'veez.sdk.php.requests',
                            'type' => 'counter',
                            'value' => 1,
                            'attributes' => $metricAttrs,
                        ],
                        [
                            'timestamp' => $endTs,
                            'trace_id' => $tx['trace_id'],
                            'span_id' => $tx['span_id'],
                            'name' => 'veez.sdk.php.duration_ms',
                            'type' => 'distribution',
                            'unit' => 'millisecond',
                            'value' => $durationMs,
                            'attributes' => $metricAttrs,
                        ],
                    ],
                ],
            ],
        ], $eventId, $tx['trace_id']);
    }

    public function captureLog(string $level, string $body, array $attributes = [], ?string $traceId = null): void {
        if (!$this->enabled) return;
        $norm = strtolower($level);
        if ($norm === 'warning') $norm = 'warn';
        if (!isset(self::SEVERITY_MAP[$norm])) $norm = 'info';

        $item = [
            'timestamp' => microtime(true),
            'level' => $norm,
            'severity_number' => self::SEVERITY_MAP[$norm],
            'body' => $body,
            'attributes' => $this->formatAttributes(array_merge([
                'sentry.environment' => $this->environment,
                'sentry.release' => $this->release,
            ], $attributes)),
        ];
        if ($traceId) $item['trace_id'] = $traceId;

        $this->sendEnvelope([
            [
                'header' => [
                    'type' => 'log',
                    'item_count' => 1,
                    'content_type' => 'application/vnd.sentry.items.log+json',
                ],
                'body' => ['items' => [$item]],
            ],
        ]);
    }

    public function captureError(\Throwable $exception, array $tags = [], array $extra = []): void {
        if (!$this->enabled) return;
        $eventId = bin2hex(random_bytes(16));
        $event = [
            'event_id' => $eventId,
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'platform' => 'php',
            'level' => 'error',
            'environment' => $this->environment,
            'release' => $this->release,
            'sdk' => ['name' => 'veezdelivery.sdk.php', 'version' => '1.1.0'],
            'exception' => [
                'values' => [[
                    'type' => get_class($exception),
                    'value' => $exception->getMessage(),
                ]],
            ],
            'tags' => array_merge(['php_version' => PHP_VERSION], $tags),
            'extra' => $extra,
        ];
        $this->sendEnvelope([['header' => ['type' => 'event'], 'body' => $event]], $eventId);
    }
}
