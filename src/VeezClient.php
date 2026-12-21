<?php

namespace VeezDelivery;

/**
 * Cliente oficial en PHP para la API REST de VeezDelivery.
 */
class VeezClient {
    public const BOOKING_STATUSES = [
        'PAYMENT_PENDING', 'SCHEDULED', 'NEW', 'ACCEPTED', 'ARRIVED',
        'STARTED', 'REACHED', 'COMPLETE', 'RETURNING_TO_SENDER',
        'RETURNED_TO_SENDER', 'FAILED_DELIVERY', 'RESCHEDULED', 'CANCELLED'
    ];

    public const FAILURE_REASON_CODES = [
        'RECEIVER_ABSENT', 'BAD_ADDRESS', 'REJECTED_BY_RECEIVER',
        'ACCESS_DENIED', 'PACKAGE_DAMAGED', 'OTHER'
    ];

    private string $apiKey;
    private string $baseUrl;
    private ?string $siteUrl;
    private string $platform;
    private SentryReporter $telemetry;

    /**
     * Constructor del cliente VeezDelivery.
     *
     * @param string      $apiKey          Clave API de VeezDelivery.
     * @param string      $baseUrl         URL base de la API (opcional).
     * @param bool        $enableTelemetry Habilitar reportes técnicos de errores a Sentry (opt-in, opcional).
     * @param string|null $sentryDsn       DSN personalizado de Sentry (opcional).
     * @param string|null $siteUrl         URL del sitio web/hosting para registro multi-conexión (opcional).
     * @param string      $platform        Plataforma de integración (opcional, por defecto 'api').
     */
    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.veez.cl/api/v1',
        bool $enableTelemetry = false,
        ?string $sentryDsn = null,
        ?string $siteUrl = null,
        string $platform = 'api'
    ) {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException('VeezClient: Se requiere apiKey para instanciar el SDK en PHP.');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->siteUrl = $siteUrl;
        $this->platform = $platform ?: 'api';
        $this->telemetry = new SentryReporter($enableTelemetry, $sentryDsn);
    }

    /**
     * Ejecuta solicitudes HTTP cURL a la API REST.
     */
    private function request(string $endpoint, string $method = 'POST', array $data = []): array {
        $upperMethod = strtoupper($method);
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        $tx = $this->telemetry->startTransaction("{$upperMethod} {$endpoint}", 'http.client');

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $upperMethod);

        $headers = [
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
            'X-Platform: ' . $this->platform,
            'sentry-trace: ' . $tx['sentry_trace']
        ];
        if (!empty($this->siteUrl)) {
            $headers[] = 'X-Store-Url: ' . $this->siteUrl;
        }

        if (!empty($data) && in_array($upperMethod, ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            $ex = new \RuntimeException("VeezClient Error de conexión cURL: {$error}");
            $this->telemetry->captureError($ex, ['endpoint' => $endpoint, 'method' => $upperMethod, 'kind' => 'curl_error']);
            $this->telemetry->captureLog('error', "Veez PHP SDK cURL error on {$upperMethod} {$endpoint}", ['endpoint' => $endpoint, 'method' => $upperMethod], $tx['trace_id']);
            $this->telemetry->finishTransaction($tx, 'internal_error', ['endpoint' => $endpoint, 'method' => $upperMethod]);
            throw $ex;
        }

        $decoded = json_decode($response, true);
        if ($httpCode >= 400) {
            $msg = $decoded['error']['message'] ?? "HTTP Error {$httpCode}";
            $ex = new \RuntimeException("[VeezAPI Error {$httpCode}]: {$msg}");
            $errTags = ['endpoint' => $endpoint, 'method' => $upperMethod, 'http_status' => (string) $httpCode];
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

        return $decoded ?? [];
    }

    /**
     * Cotiza una tarifa de envío express.
     */
    public function getShippingQuote(array $params): array {
        return $this->request('/shipping/quote', 'POST', $params);
    }

    /**
     * Crea e ingresa una nueva orden de despacho.
     *
     * Parámetros soportados en $params:
     * - array  $pickup          Dirección de retiro
     * - array  $dropoff         Dirección de entrega
     * - string $customer_name   Nombre del cliente/destinatario
     * - string $customer_phone  Teléfono del cliente/destinatario
     * - string $customer_tax_id Identificación fiscal multi-país del destinatario (RUT/DNI/RUC/CUIT/RFC/CPF/NIT)
     * - string $customer_rut    Alias retrocompatible de customer_tax_id
     * - string $reference_id    Referencia externa de la orden (opcional)
     * - array  $items           Artículos/Líneas del pedido (opcional)
     * - string $idempotency_key Clave de idempotencia única (opcional)
     */
    public function createOrder(array $params): array {
        return $this->request('/orders', 'POST', $params);
    }

    /**
     * Obtiene los detalles de un pedido por ID.
     */
    public function getOrder(string $id): array {
        return $this->request("/orders/{$id}", 'GET');
    }

    /**
     * Cancela una orden de reparto.
     */
    public function cancelOrder(string $id, ?string $reason = null): array {
        return $this->request("/orders/{$id}/cancel", 'POST', ['reason' => $reason]);
    }

    /**
     * Obtiene la posición y estado de rastreo en tiempo real.
     */
    public function getTrackingDetails(string $reference): array {
        return $this->request("/tracking/{$reference}", 'GET');
    }

    /**
     * Registra y activa de inmediato un sitio web/hosting como conexión independiente.
     */
    public function activateConnection(string $siteUrl, ?string $name = null, ?string $platform = null): array {
        $payload = [
            'site_url' => $siteUrl,
            'platform' => $platform ?? $this->platform
        ];
        if ($name !== null) {
            $payload['name'] = $name;
        }
        return $this->request('/merchants/connections/activate', 'POST', $payload);
    }

    /**
     * Lista todas las conexiones de sitios web/hostings del comercio.
     */
    public function listConnections(): array {
        return $this->request('/merchants/connections', 'GET');
    }

    /**
     * Crea una nueva conexión de sitio web (con credenciales dedicadas opcionales).
     */
    public function createConnection(array $params): array {
        return $this->request('/merchants/connections', 'POST', $params);
    }

    /**
     * Actualiza estado (active/paused) o configuración de una conexión específica.
     */
    public function updateConnection(string $connectionId, array $params): array {
        return $this->request("/merchants/connections/{$connectionId}", 'PATCH', $params);
    }

    /**
     * Rota atómicamente las claves dedicadas de una conexión específica.
     */
    public function rotateConnectionKey(string $connectionId): array {
        return $this->request("/merchants/connections/{$connectionId}/rotate-key", 'POST');
    }

    /**
     * Revoca y elimina una conexión específica sin afectar las demás conexiones del comercio.
     */
    public function deleteConnection(string $connectionId): array {
        return $this->request("/merchants/connections/{$connectionId}", 'DELETE');
    }

    /**
     * Completa la entrega de un envío con evidencia POD y geocerca.
     */
    public function deliverOrder(string $id, array $params = []): array {
        return $this->request("/orders/{$id}/deliver", 'POST', $params);
    }

    /**
     * Consolida lotes de despacho por zona y tipo de vehículo.
     */
    public function consolidateBatches(array $params): array {
        return $this->request('/orders/consolidate', 'POST', $params);
    }

    /**
     * Obtiene el perfil y configuración actual del comercio autenticado.
     */
    public function getMerchantProfile(): array {
        return $this->request('/merchants/me', 'GET');
    }

    /**
     * Actualiza la configuración operativa del comercio autenticado.
     */
    public function updateMerchantSettings(array $params): array {
        return $this->request('/merchants/settings', 'PATCH', $params);
    }
}
