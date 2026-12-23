# VeezDelivery PHP SDK (`veezdelivery/veez-sdk` v1.1.0)

SDK oficial en PHP para integrar **VeezDelivery API REST v1.4** en aplicaciones Laravel, Symfony, WordPress y PHP nativo, con soporte completo para **multi-país / multi-región**, **Organizaciones**, **Mis destinatarios** y **webhooks**.

## Requisitos

- PHP `>= 7.4` (compatible con PHP 8.x)
- Extensiones `ext-curl` y `ext-json`

## Instalación

```bash
composer require veezdelivery/veez-sdk
```

## Uso básico

```php
<?php
require 'vendor/autoload.php';

use VeezDelivery\VeezClient;
use VeezDelivery\VeezApiException;

$veez = new VeezClient(
    apiKey: 'vz_live_tu_api_key',
    baseUrl: 'https://api.veez.cl/api/v1',
    enableTelemetry: false,
    sentryDsn: null,
    siteUrl: 'https://mitienda.com',
    platform: 'api',
    apiSecret: 'vz_sec_tu_api_secret',
    isTestMode: false
);

// 1. Perfil de organización, bodegas y vehículos del país activo
$profile = $veez->getMerchantProfile();
$organizations = $veez->listOrganizations();
$warehouses = $veez->listWarehouses();
$cartypes = $veez->listCarTypes();

// 2. Cotizar envío
$quote = $veez->getShippingQuote([
    'warehouse_id'    => $warehouses['warehouses'][0]['id'] ?? null,
    'destination'     => 'Av. Providencia 1234, Providencia',
    'total_weight_kg' => 1.5,
]);

// 3. Crear envío con documento fiscal multi-país obligatorio del destinatario
try {
    $order = $veez->createOrder([
        'warehouse_id'       => $warehouses['warehouses'][0]['id'] ?? null,
        'dropoff_address'    => 'Av. Providencia 1234, Providencia',
        'customer_name'      => 'Camila Soto',
        'customer_phone'     => '+56912345678',
        'customer_tax_id'    => '12.345.678-5', // RUT/DNI/CUIT/RUC/RFC/CPF/NIT/EIN/NIF según país
        'save_recipient'     => true,
        'total_pieces'       => 2,
        'idempotency_key'    => 'order-10045',
    ]);
} catch (VeezApiException $e) {
    error_log($e->getStatusCode() . ' ' . $e->getErrorCode() . ': ' . $e->getMessage());
}

// 4. Mis destinatarios (búsqueda paginada, upsert e importación masiva)
$recipients = $veez->listRecipients(['q' => 'Camila', 'page' => 1, 'pageSize' => 25]);
$veez->upsertRecipient([
    'tax_id'    => '12.345.678-5',
    'full_name' => 'Camila Soto',
    'phone'     => '+56912345678',
    'addresses' => [
        ['label' => 'Oficina', 'address' => 'Av. Apoquindo 4500, Las Condes', 'isDefault' => true],
    ],
]);

// 5. Verificar webhook entrante
$isValid = VeezClient::verifyWebhookBearer($_SERVER['HTTP_AUTHORIZATION'] ?? null, 'vz_sec_tu_api_secret');
```

## Pruebas

```bash
php tests/sdk_test.php
```
