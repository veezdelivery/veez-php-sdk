# Veez Delivery PHP SDK (`veezdelivery/veez-sdk` v1.1.2)

SDK oficial en PHP para integrar **Veez Delivery** (logística urbana y envíos express de última milla en Latinoamérica, API REST v1.4.0) en aplicaciones Laravel, Symfony, WordPress y PHP nativo, con soporte para **multi-país dinámico (`country_rules` + `checksumAlgorithm`)**, **Organizaciones**, **clases de envío (`shipping_classes` / `vehicle_rules`)**, **preferencia de pago (`payment_preference`: `wallet` por defecto)**, **Mis destinatarios** y **webhooks firmados (`X-Veez-Signature`)**.

## Qué es Veez Delivery

**Veez Delivery** es una plataforma de logística urbana y envíos express de última milla multi-país para comercios, tiendas e-commerce y empresas en Latinoamérica. Permite cotizar tarifas de despacho en tiempo real, asignar repartidores urbanos con seguimiento en vivo y PIN de entrega, administrar bodegas y organizaciones independientes por país, gestionar destinatarios frecuentes y automatizar pedidos desde **PHP / Laravel / Symfony / WordPress**, **Node.js**, **WooCommerce**, **Shopify**, **Tiendanube / Nuvemshop**, **Odoo ERP**, **Mercado Libre Flex**, la **API REST v1.4.0** y el **servidor MCP**.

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
    apiKey: 'vz_acc_tu_clave_global',
    baseUrl: 'https://api.veezdelivery.com/api/v1',
    enableTelemetry: false,
    sentryDsn: null,
    siteUrl: 'https://mitienda.com',
    platform: 'api',
    apiSecret: 'vz_sec_live_tu_secret_conexion',
    isTestMode: false
);

// 1. Perfil de organización, bodegas y vehículos del país activo
$profile = $veez->getMerchantProfile();
$organizations = $veez->listOrganizations();
$warehouses = $veez->listWarehouses();
$cartypes = $veez->listCarTypes();

// 2. Cotizar envío (con soporte de clases de envío por producto)
$quote = $veez->getShippingQuote([
    'warehouse_id'     => $warehouses['warehouses'][0]['id'] ?? null,
    'destination'      => 'Av. Providencia 1234, Providencia',
    'total_weight_kg'  => 1.5,
    'shipping_classes' => ['fragil'],
]);

// 3. Crear envío con documento obligatorio del destinatario según country_rules
try {
    $order = $veez->createOrder([
        'warehouse_id'       => $warehouses['warehouses'][0]['id'] ?? null,
        'dropoff_address'    => 'Av. Providencia 1234, Providencia',
        'customer_name'      => 'Camila Soto',
        'customer_phone'     => '+56912345678',
        'customer_tax_id'    => '12.345.678-5', // Validado dinámicamente según country_rules.personal/company
        'payment_mode'       => 'wallet',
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

// 5. Verificar webhook entrante firmado con HMAC-SHA256 (X-Veez-Signature)
$rawBody = file_get_contents('php://input') ?: '';
$isValid = VeezClient::verifyWebhookHmac($rawBody, $_SERVER['HTTP_X_VEEZ_SIGNATURE'] ?? null, 'vz_sec_live_tu_secret_conexion');
```

## Comenzar con Veez Delivery

Crea tu cuenta en [app.veezdelivery.com](https://app.veezdelivery.com), genera una clave global (`vz_acc_...`) y un secret de pruebas (`vz_sec_test_...`) en **Integraciones** para cotizar y simular envíos sin cargos reales antes de activar producción (`vz_sec_live_...`).

## Pruebas

```bash
php tests/sdk_test.php
```
