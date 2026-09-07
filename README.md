
> [!CAUTION]
> ## REGLA CRÍTICA OBLIGATORIA: NO FALLBACK, NO HARDCODED DYNAMIC DATA, MEJOR TIRAR ERROR
> 1. **CERO FALLBACKS SILENCIOSOS**: Queda terminantemente prohibido utilizar valores por defecto hardcodeados, asignaciones aproximadas por nombre o fallbacks silenciosos cuando se procesan entidades o datos dinámicos (vehículos, tarifas, tramos de peso, reglas de despacho, capacidades máximas, configuraciones de comercio, distancias o bypass de pagos).
> 2. **NO HARDCODED DYNAMIC DATA**: Todo dato dinámico (tipos de vehículos, tarifas, pesos, dimensiones, horarios, datos de comercio) DEBE provenir 100% de la base de datos (Firestore/RTDB). Queda prohibido mantener seeds estáticos obsoletos o constantes de sustitución en código.
> 3. **MEJOR TIRAR ERROR EXPLÍCITO**: Si los datos requeridos no existen en la base de datos o si una entidad/solicitud no califica dentro de las reglas dinámicas configuradas, **DEBE GENERARSE UN ERROR EXPLÍCITO INMEDIATO** (ej. HTTP 400/422 con mensaje descriptivo, excepciones claras o alertas visibles en UI) en lugar de asumir un valor por defecto o continuar con datos ficticios.


<p align="center">
  <a href="https://veez.cl">
    <img src="https://firebasestorage.googleapis.com/v0/b/veezdelivery.firebasestorage.app/o/veez-icon-for-light-background-client.png?alt=media&token=bc6717fc-122c-49f0-a4b4-bbf17d99ced3" alt="VeezDelivery Logo" width="180" />
  </a>
</p>

<h1 align="center">VeezDelivery PHP SDK 🐘</h1>

<p align="center">
  <b>SDK oficial en PHP (7.4 / 8.x) para la API REST de VeezDelivery</b><br>
  <i>La plataforma de logística express, entregas en el mismo día y última milla en Chile 🇨🇱</i>
</p>

<p align="center">
  <a href="https://veez.cl">🌐 Sitio Web Oficial (veez.cl)</a> •
  <a href="https://docs.veez.cl">📚 Documentación de API (docs.veez.cl)</a>
</p>

---

## 🏢 Sobre VeezDelivery

**[VeezDelivery](https://veez.cl)** es la plataforma tecnológica de logística de última milla e intradiaria en Chile. Conecta e-commerce, comercios, pymes y restaurantes con nuestra flota de repartidores para realizar entregas ultra-rápidas con seguimiento GPS en vivo, confirmación de entrega (POD) y algoritmos inteligentes de cotización.

---

## ✨ Características Destacadas

- ⚡ **Cotización de Tarifas Instantánea**: Calcula precios exactos y tiempos estimados de llegada usando geocoordenadas (Latitud/Longitud).
- 📦 **Gestión de Pedidos Express**: Creación, consulta y cancelación de solicitudes de reparto.
- 📍 **Seguimiento GPS en Tiempo Real**: Rastreo en directo de la posición del repartidor y estado del paquete.
- 🔒 **Soporte de Idempotencia**: Previene la duplicación accidental de pedidos con `idempotency_key`.
- 🐘 **Zero Dependencies**: Implementación ligera basada en cURL de PHP nativo (compatible con PHP 7.4, 8.0, 8.1, 8.2 y 8.3).

---

## 📦 Instalación vía Composer

```bash
composer require veezdelivery/veez-sdk
```

---

## 🚀 Uso Rápido en PHP

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use VeezDelivery\VeezClient;

// Inicializar el cliente con tu API Key de Veez
$veez = new VeezClient("TU_API_KEY_AQUI");

// 1. Cotizar un envío express
$quote = $veez->getShippingQuote([
    'origin' => [
        'address' => 'Av. Providencia 1234, Santiago, Chile',
        'coords' => ['lat' => -33.4262, 'lng' => -70.6121]
    ],
    'destination' => [
        'address' => 'Av. Apoquindo 4500, Las Condes, Chile',
        'coords' => ['lat' => -33.4115, 'lng' => -70.5781]
    ],
    'total_weight_kg' => 2.5
]);

echo "Precio: " . $quote['price'] . " " . $quote['currency'] . "\n";

// 2. Crear un pedido de delivery
$order = $veez->createOrder([
    'pickup' => ['address' => 'Av. Providencia 1234, Santiago'],
    'dropoff' => ['address' => 'Av. Apoquindo 4500, Las Condes'],
    'customer_name' => 'Juan Pérez',
    'customer_phone' => '+56912345678',
    'customer_rut' => '12345678-9',
    'idempotency_key' => 'idemp_php_9921'
]);

echo "Booking ID: " . $order['booking_id'] . "\n";
```

---

## 🔗 Recursos & Enlaces Útiles

- 🌐 **Sitio Web Oficial**: [https://veez.cl](https://veez.cl)
- 📚 **Portal de Documentación**: [https://docs.veez.cl](https://docs.veez.cl)
- 🖥️ **Repositorio en GitHub**: [https://github.com/veezdelivery/veez-php-sdk](https://github.com/veezdelivery/veez-php-sdk)
- ✉️ **Soporte & Consultas**: [soporte@veez.cl](mailto:soporte@veez.cl)

---

## 📄 Licencia

Propiedad exclusiva de **VeezDelivery**. Todos los derechos reservados.
