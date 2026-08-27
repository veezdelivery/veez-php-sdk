<?php

namespace VeezDelivery;

/**
 * Cliente oficial en PHP para la API REST de VeezDelivery.
 */
class VeezClient {
    private string $apiKey;
    private string $baseUrl;

    /**
     * Constructor del cliente VeezDelivery.
     *
     * @param string $apiKey  Clave API de VeezDelivery.
     * @param string $baseUrl URL base de la API (opcional).
     */
    public function __construct(string $apiKey, string $baseUrl = 'https://us-central1-veezdelivery.cloudfunctions.net/api/v1') {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException('VeezClient: Se requiere apiKey para instanciar el SDK en PHP.');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Ejecuta solicitudes HTTP cURL a la API REST.
     */
    private function request(string $endpoint, string $method = 'POST', array $data = []): array {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        
        $headers = [
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey
        ];
        
        if (!empty($data) && in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new \RuntimeException("VeezClient Error de conexión cURL: {$error}");
        }
        
        $decoded = json_decode($response, true);
        if ($httpCode >= 400) {
            $msg = $decoded['error']['message'] ?? "HTTP Error {$httpCode}";
            throw new \RuntimeException("[VeezAPI Error {$httpCode}]: {$msg}");
        }
        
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
     * - string $customer_rut    RUT del cliente/destinatario (para match y alertas push)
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
}
