# VeezDelivery PHP SDK 🐘

> SDK Oficial en PHP para la API REST de VeezDelivery.

El SDK en PHP de **VeezDelivery** permite integrar fácilmente cotizaciones de envíos, creación de pedidos de despacho express y seguimiento en tiempo real en proyectos PHP, Laravel, WordPress y WooCommerce.

## 📦 Instalación

Vía Composer:

```bash
composer require veezdelivery/veez-sdk
```

## 🚀 Uso Rápido

```php
<?php

require 'vendor/autoload.php';

use VeezDelivery\VeezClient;

// Instanciar cliente con tu API Key
$veez = new VeezClient('TU_API_KEY_AQUI');

// 1. Cotizar envío express
$quote = $veez->getShippingQuote([
    'origin' => [
        'address' => 'Av. Providencia 1234, Santiago, Chile'
    ],
    'destination' => [
        'address' => 'Av. Apoquindo 4500, Las Condes, Chile'
    ],
    'total_weight_kg' => 2.5
]);

echo "Precio Estimado: " . $quote['price'] . " " . $quote['currency'] . "\n";

// 2. Crear pedido de delivery
$order = $veez->createOrder([
    'pickup' => ['address' => 'Av. Providencia 1234, Santiago'],
    'dropoff' => ['address' => 'Av. Apoquindo 4500, Las Condes'],
    'customer_name' => 'Juan Pérez',
    'customer_phone' => '+56912345678',
    'reference_id' => 'ORD-1092'
]);

echo "Booking ID: " . $order['booking_id'] . "\n";
echo "URL Seguimiento: " . $order['tracking_url'] . "\n";

// 3. Consultar estado en tiempo real
$tracking = $veez->getTrackingDetails($order['booking_id']);
echo "Estado actual: " . $tracking['status'] . "\n";
```

## ⚙️ Métodos Disponibles

- `getShippingQuote(array $params)`: Cotización de envíos y tarifas.
- `createOrder(array $params)`: Creación e ingreso de órdenes.
- `getOrder(string $id)`: Detalle e historial de pedido.
- `cancelOrder(string $id, ?string $reason = null)`: Cancelación de pedido.
- `getTrackingDetails(string $reference)`: Posición y datos del repartidor en vivo.

## 📄 Licencia

Privado & Propietario. Todos los derechos reservados por **VeezDelivery**.
