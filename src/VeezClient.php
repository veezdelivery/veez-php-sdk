<?php

namespace VeezDelivery;

use VeezDelivery\Concerns\ManagesRecipients;

/**
 * Cliente oficial en PHP para la API REST v1.4 de VeezDelivery.
 * Soporta operación multi-país, Organizaciones, Mis destinatarios, envíos y webhooks.
 */
class VeezClient {
    use ManagesRecipients;

    public const BOOKING_STATUSES = VeezStatus::BOOKING_STATUSES;
    public const TERMINAL_BOOKING_STATUSES = VeezStatus::TERMINAL_BOOKING_STATUSES;
    public const IN_TRANSIT_BOOKING_STATUSES = VeezStatus::IN_TRANSIT_BOOKING_STATUSES;
    public const FAILURE_REASON_CODES = VeezStatus::FAILURE_REASON_CODES;

    private string $apiKey;
    private string $baseUrl;
    private ?string $siteUrl;
    private string $platform;
    private ?string $apiSecret;
    private bool $isTestMode;
    private ?string $pluginVersion;
    private SentryReporter $telemetry;

    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.veezdelivery.com/api/v1',
        bool $enableTelemetry = false,
        ?string $sentryDsn = null,
        ?string $siteUrl = null,
        string $platform = 'api',
        ?string $apiSecret = null,
        bool $isTestMode = false,
        ?string $pluginVersion = null
    ) {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException('VeezClient: Se requiere apiKey para instanciar el SDK en PHP.');
        }
        if (strpos($apiKey, 'vz_acc_') === 0 && empty($apiSecret)) {
            throw new \InvalidArgumentException('VeezClient: Las claves globales vz_acc_... requieren apiSecret (vz_sec_live_... o vz_sec_test_...).');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->siteUrl = $siteUrl;
        $this->platform = $platform ?: 'api';
        $this->apiSecret = $apiSecret;
        $this->isTestMode = $isTestMode;
        $this->pluginVersion = $pluginVersion;
        $this->telemetry = new SentryReporter(
            $enableTelemetry,
            $sentryDsn,
            $isTestMode ? 'sandbox' : 'production'
        );
    }

    public static function normalizeBookingStatus(string $status): string {
        return VeezStatus::normalize($status);
    }

    public static function isTerminalBookingStatus(string $status): bool {
        return VeezStatus::isTerminal($status);
    }

    public static function isInTransitBookingStatus(string $status): bool {
        return VeezStatus::isInTransit($status);
    }

    public static function verifyWebhookBearer(?string $authorizationHeader, string $expectedSecret): bool {
        return VeezStatus::verifyWebhookBearer($authorizationHeader, $expectedSecret);
    }

    public static function verifyWebhookHmac(
        string $rawBody,
        ?string $signatureHeader,
        string $secret,
        bool $rawBase64 = false
    ): bool {
        return VeezStatus::verifyWebhookHmac($rawBody, $signatureHeader, $secret, $rawBase64);
    }

    protected function request(
        string $endpoint,
        string $method = 'POST',
        array $data = [],
        array $query = [],
        array $extraHeaders = []
    ): array {
        $upperMethod = strtoupper($method);
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        if (!empty($query)) {
            $filtered = array_filter($query, static function ($v) {
                return $v !== null && $v !== '';
            });
            if (!empty($filtered)) {
                $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($filtered);
            }
        }

        $tx = $this->telemetry->startTransaction("{$upperMethod} {$endpoint}", 'http.client');
        $responseHeaders = [];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $upperMethod);
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($curl, $headerLine) use (&$responseHeaders) {
            $parts = explode(':', $headerLine, 2);
            if (count($parts) === 2) {
                $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return strlen($headerLine);
        });

        $headers = [
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
            'X-Platform: ' . $this->platform,
            'sentry-trace: ' . $tx['sentry_trace'],
        ];
        if (!empty($this->apiSecret)) {
            $headers[] = 'X-API-Secret: ' . $this->apiSecret;
        }
        if (!empty($this->siteUrl)) {
            $headers[] = 'X-Store-Url: ' . $this->siteUrl;
        }
        if (!empty($this->pluginVersion)) {
            $headers[] = 'X-Plugin-Version: ' . $this->pluginVersion;
        }
        if ($this->isTestMode) {
            $headers[] = 'X-Test-Mode: true';
        }
        foreach ($extraHeaders as $k => $v) {
            $headers[] = "{$k}: {$v}";
        }

        if (!empty($data) && in_array($upperMethod, ['POST', 'PUT', 'PATCH'], true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            $ex = new \RuntimeException("VeezClient Error de conexión cURL: {$error}");
            $this->telemetry->captureError($ex, ['endpoint' => $endpoint, 'method' => $upperMethod, 'kind' => 'curl_error']);
            $this->telemetry->captureLog('error', "Veez PHP SDK cURL error on {$upperMethod} {$endpoint}", ['endpoint' => $endpoint, 'method' => $upperMethod], $tx['trace_id']);
            $this->telemetry->finishTransaction($tx, 'internal_error', ['endpoint' => $endpoint, 'method' => $upperMethod]);
            throw $ex;
        }

        $decoded = is_string($response) ? json_decode($response, true) : [];
        if ($httpCode >= 400) {
            $errObj = is_array($decoded['error'] ?? null) ? $decoded['error'] : null;
            $msg = $errObj['message'] ?? (is_string($decoded['error'] ?? null) ? $decoded['error'] : "HTTP Error {$httpCode}");
            $errCode = $errObj['code'] ?? "HTTP_{$httpCode}";
            $details = is_array($errObj['details'] ?? null) ? $errObj['details'] : null;
            $requestId = $responseHeaders['x-request-id'] ?? null;

            $ex = new VeezApiException("[VeezAPI Error {$httpCode}]: {$msg}", $httpCode, $errCode, $details, $requestId);
            $errTags = ['endpoint' => $endpoint, 'method' => $upperMethod, 'http_status' => (string) $httpCode, 'error_code' => $errCode];
            if ($httpCode >= 500) {
                $this->telemetry->captureError($ex, $errTags);
            }
            $this->telemetry->captureLog($httpCode >= 500 ? 'error' : 'warn', $ex->getMessage(), $errTags, $tx['trace_id']);
            $this->telemetry->finishTransaction($tx, $httpCode >= 500 ? 'internal_error' : 'invalid_argument', $errTags);
            throw $ex;
        }

        $okTags = ['endpoint' => $endpoint, 'method' => $upperMethod, 'http_status' => (string) $httpCode];
        $this->telemetry->captureLog('info', "Veez PHP SDK {$upperMethod} {$endpoint} -> HTTP {$httpCode}", $okTags, $tx['trace_id']);
        $this->telemetry->finishTransaction($tx, 'ok', $okTags);

        return is_array($decoded) ? $decoded : [];
    }

    // --- COTIZACIÓN Y ENVÍOS ---
    public function getShippingQuote(array $params): array {
        return $this->request('/shipping/quote', 'POST', $params);
    }

    public function createOrder(array $params): array {
        $extraHeaders = [];
        if (!empty($params['idempotency_key'])) {
            $extraHeaders['Idempotency-Key'] = (string) $params['idempotency_key'];
        }
        return $this->request('/orders', 'POST', $params, [], $extraHeaders);
    }

    public function getOrder(string $id): array {
        return $this->request('/orders/' . rawurlencode($id), 'GET');
    }

    public function cancelOrder(string $id, ?string $reason = null): array {
        return $this->request('/orders/' . rawurlencode($id) . '/cancel', 'POST', ['reason' => $reason]);
    }

    public function deliverOrder(string $id, array $params = []): array {
        return $this->request('/orders/' . rawurlencode($id) . '/deliver', 'POST', $params);
    }

    public function consolidateBatches(array $params): array {
        return $this->request('/orders/consolidate', 'POST', $params);
    }

    public function getTrackingDetails(string $reference): array {
        return $this->request('/tracking/' . rawurlencode($reference), 'GET');
    }

    // --- ORGANIZACIÓN, BODEGAS Y VEHÍCULOS MULTI-PAÍS ---
    public function getMerchantProfile(): array {
        return $this->request('/merchants/me', 'GET');
    }

    public function listOrganizations(): array {
        return $this->request('/merchants/organizations', 'GET');
    }

    public function listWarehouses(): array {
        return $this->request('/merchants/warehouses', 'GET');
    }

    public function listCarTypes(): array {
        return $this->request('/merchants/cartypes', 'GET');
    }

    public function updateMerchantSettings(array $params): array {
        return $this->request('/merchants/settings', 'PATCH', $params);
    }

    // --- CONEXIONES POR SITIO WEB / HOSTING ---
    public function activateConnection(string $siteUrl, ?string $name = null, ?string $platform = null, array $extra = []): array {
        $payload = array_merge($extra, [
            'site_url' => $siteUrl,
            'platform' => $platform ?? $this->platform,
        ]);
        if ($name !== null) {
            $payload['name'] = $name;
        }
        return $this->request('/merchants/connections/activate', 'POST', $payload);
    }

    public function listConnections(): array {
        return $this->request('/merchants/connections', 'GET');
    }

    public function createConnection(array $params): array {
        return $this->request('/merchants/connections', 'POST', $params);
    }

    public function updateConnection(string $connectionId, array $params): array {
        return $this->request('/merchants/connections/' . rawurlencode($connectionId), 'PATCH', $params);
    }

    public function rotateConnectionKey(string $connectionId): array {
        return $this->request('/merchants/connections/' . rawurlencode($connectionId) . '/rotate-key', 'POST');
    }

    public function deleteConnection(string $connectionId): array {
        return $this->request('/merchants/connections/' . rawurlencode($connectionId), 'DELETE');
    }
}
