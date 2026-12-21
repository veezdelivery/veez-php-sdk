
> [!CAUTION]
> ## REGLA NIVEL 1 — NIVEL DIOS (PRIORIDAD MÁXIMA — OBLIGATORIO ABSOLUTO): NINGÚN ARCHIVO DEBE SUPERAR LAS 300 LÍNEAS (DIVISIÓN OBLIGATORIA EN ARCHIVOS CORTOS Y DEDICADOS — CÓDIGO ANTIGUO Y NUEVO)
> 1. **LÍMITE MÁXIMO ESTRICTO DE 300 LÍNEAS**: Ningún archivo de código fuente en toda la plataforma (**Web**: `landing`, `webapp`, `admin`, `fleetadmin`, `docs_site`; **Mobile**: `client`, `driver`; **Backend**: `services/functions`, `services/worker`; y `packages/common`) puede superar las **300 líneas**. Queda terminantemente prohibido crear o mantener archivos monolíticos de más de 300 líneas.
> 2. **DIVISIÓN OBLIGATORIA EN ARCHIVOS CORTOS Y DEDICADOS**: Para garantizar máxima mantenibilidad, legibilidad y facilidad de prueba, toda pantalla, módulo, servicio o componente complejo DEBE dividirse en archivos más cortos y con una única responsabilidad clara (subcomponentes atómicos, hooks personalizados, controladores, servicios, helpers/utilidades, constantes, validadores, sub-vistas y archivos `.styles.js` dedicados).
> 3. **APLICA A ARCHIVOS ANTIGUOS Y NUEVOS SIN EXCEPCIONES**:
>    - **Archivos nuevos**: Todo archivo nuevo DEBE nacer con un máximo estricto de **300 líneas** desde el primer commit, estructurado modularmente desde su creación.
>    - **Archivos antiguos/existentes**: Al tocar, modificar, depurar o refactorizar cualquier archivo existente que supere o vaya a superar las **300 líneas**, es **OBLIGATORIO** dividirlo en archivos más cortos y dedicados en la misma intervención.

> [!CAUTION]
> ## REGLA CRÍTICA OBLIGATORIA: PROYECTO REAL DE PRODUCCIÓN (NO ES UN PROTOTIPO)
> 1. **SISTEMA REAL EN PRODUCCIÓN**: Este proyecto es un sistema real, activo y pensado 100% para **producción** (con usuarios, comercios, repartidores, pagos y operaciones reales). **NO es un prototipo, MVP desechable, maqueta ni prueba de concepto.**
> 2. **ESTÁNDAR DE INGENIERÍA DE PRODUCCIÓN**: Toda implementación, arquitectura, cambio de código, integración, regla de seguridad, migración o interfaz DEBE diseñarse y ejecutarse con rigor de producción: seguridad real, validaciones estrictas, manejo explícito de errores, atomicidad/transacciones, rendimiento, escalabilidad, mantenibilidad y cero atajos temporales.
> 3. **PROHIBICIÓN DE SOLUCIONES DE PROTOTIPO**: Queda terminantemente prohibido introducir mocks, datos ficticios/hardcodeados, hacks temporales, "TODOs para después", parches frágiles o lógica simulada en código productivo. Cada entrega debe quedar lista y segura para operar en producción real.

> [!CAUTION]
> ## REGLA CRÍTICA OBLIGATORIA: NO FALLBACK, NO HARDCODED DYNAMIC DATA, MEJOR TIRAR ERROR
> 1. **CERO FALLBACKS SILENCIOSOS**: Queda terminantemente prohibido utilizar valores por defecto hardcodeados, asignaciones aproximadas por nombre o fallbacks silenciosos cuando se procesan entidades o datos dinámicos (vehículos, tarifas, tramos de peso, reglas de despacho, capacidades máximas, configuraciones de comercio, distancias o bypass de pagos).
> 2. **NO HARDCODED DYNAMIC DATA**: Todo dato dinámico (tipos de vehículos, tarifas, pesos, dimensiones, horarios, datos de comercio) DEBE provenir 100% de la base de datos (Firestore/RTDB). Queda prohibido mantener seeds estáticos obsoletos o constantes de sustitución en código.
> 3. **MEJOR TIRAR ERROR EXPLÍCITO**: Si los datos requeridos no existen en la base de datos o si una entidad/solicitud no califica dentro de las reglas dinámicas configuradas, **DEBE GENERARSE UN ERROR EXPLÍCITO INMEDIATO** (ej. HTTP 400/422 con mensaje descriptivo, excepciones claras o alertas visibles en UI) en lugar de asumir un valor por defecto o continuar con datos ficticios.

> [!CAUTION]
> ## REGLA NIVEL DIOS (PRIORIDAD MÁXIMA — OBLIGATORIO ABSOLUTO): i18n AL 100% EN TODA LA PLATAFORMA (WEB Y MOBILE — CÓDIGO ANTIGUO Y NUEVO)
> 1. **COBERTURA 100% SIN EXCEPCIONES**: Toda la plataforma —**Web** (`landing`, `webapp`, `admin`, `fleetadmin`, `docs_site`) y **Mobile** (`client`, `driver`), además de `packages/common`— DEBE implementar internacionalización (**i18n**) al **100%**. Queda terminantemente prohibido dejar textos literales hardcodeados en JSX/TSX, componentes, pantallas, botones, etiquetas, placeholders, modales, alertas, toasts, validaciones, tooltips, tablas, navegación o mensajes visibles al usuario.
> 2. **APLICA A CÓDIGO NUEVO Y ANTIGUO**:
>    - **Código nuevo**: Todo componente, pantalla o flujo nuevo DEBE nacer 100% internacionalizado mediante claves i18n desde el primer commit.
>    - **Código antiguo/existente**: Al tocar, modificar, depurar o refactorizar cualquier archivo existente que contenga textos hardcodeados, es **OBLIGATORIO** migrar el 100% de los textos de ese archivo al sistema i18n en la misma intervención.
> 3. **PARIDAD TOTAL DE IDIOMAS**: Cada clave i18n agregada o modificada DEBE registrarse simultáneamente en **todos los idiomas soportados** (ej. `json/language-es.json`, `json/language-en.json`, `packages/common/src/other/languageDefaults.js`, diccionarios/locales de cada app web y mobile, y Realtime Database/Firestore según corresponda), garantizando cero claves huérfanas y cero textos sin traducir.

> [!CAUTION]
> ## REGLA NIVEL DIOS (PRIORIDAD MÁXIMA — OBLIGATORIO ABSOLUTO): ARCHIVOS `component-name.styles.js` (`.styles.js`) PARA TODOS LOS ESTILOS (WEB Y MOBILE — CÓDIGO ANTIGUO Y NUEVO)
> 1. **CONVENCIÓN ESTRICTA `.styles.js`**: **TODOS** los estilos de cada componente, pantalla, vista o modal en toda la plataforma (**Web y Mobile**: `client`, `driver`, `webapp`, `admin`, `fleetadmin`, `landing`, `docs_site`) DEBEN residir en su propio archivo dedicado con formato **`component-name.styles.js`** en kebab-case (ej. `header-bar.styles.js`, `order-card.styles.js`, `settings-screen.styles.js`, o `.styles.ts` en módulos TypeScript).
> 2. **APLICA A CÓDIGO NUEVO Y ANTIGUO**:
>    - **Código nuevo**: Todo componente o pantalla nueva DEBE crearse desde el inicio con su archivo `component-name.styles.js` separado.
>    - **Código antiguo/existente**: Al tocar, modificar o refactorizar cualquier archivo existente que tenga `StyleSheet.create(...)`, objetos de estilos embebidos, estilos inline/repetitivos (`style={{ ... }}` / `sx={{ ... }}` complejos) o archivos con otra convención de nombre, es **OBLIGATORIO** extraer y migrar el 100% de sus estilos a `component-name.styles.js` en la misma intervención.
> 3. **CERO ESTILOS INCRUSTADOS Y USO DE DESIGN TOKENS**: Prohibido definir bloques `StyleSheet.create(...)` o estilos extensos dentro del archivo del componente. El componente importa sus estilos desde `./component-name.styles.js`, y dicho archivo `.styles.js` DEBE consumir únicamente las keys globales de `designTokens.js` (cero colores, tamaños, pesos o tipografías hardcodeadas).

> [!CAUTION]
> ## REGLA NIVEL DIOS (PRIORIDAD MÁXIMA — OBLIGATORIO ABSOLUTO): DISEÑO 100% FLAT Y PROHIBICIÓN TOTAL DE CARDS SOBRE CARDS (WEB Y MOBILE — CÓDIGO ANTIGUO Y NUEVO)
> 1. **DISEÑO FLAT SIEMPRE (NIVEL DIOS)**: Toda la plataforma —**Web** (`landing`, `webapp`, `admin`, `fleetadmin`, `docs_site`) y **Mobile** (`client`, `driver`)— DEBE seguir estrictamente **Flat Design al 100%**. Queda terminantemente prohibido el uso de sombras flotantes, elevaciones (`elevation > 0`, `shadowColor`, `shadowOffset`, `shadowOpacity`, `shadowRadius`, `boxShadow` distinto de `'none'`), efectos 3D, neumorfismo, glassmorfismo recargado o gradientes decorativos innecesarios. La jerarquía visual se construye exclusivamente mediante superficies planas, contraste limpio, espaciado modular y bordes sutiles de 1px (o sin borde en vistas de ajustes).
> 2. **PROHIBIDO CARDS SOBRE CARDS (CERO TARJETAS ANIDADAS)**: Queda terminantemente prohibido anidar una tarjeta dentro de otra tarjeta (`Card` dentro de `Card`, `Paper` dentro de `Paper`, contenedores con borde/fondo de tarjeta dentro de otro contenedor tipo tarjeta). Para organizar subsecciones o bloques internos dentro de una tarjeta, DEBEN usarse únicamente **divisores horizontales limpios** (`1px`), espaciado, tipografía jerárquica o filas planas sin marco/caja adicional.
> 3. **APLICA A CÓDIGO NUEVO Y ANTIGUO**:
>    - **Código nuevo**: Toda pantalla, vista, modal o componente nuevo DEBE nacer 100% Flat y sin tarjetas anidadas desde el primer commit.
>    - **Código antiguo/existente**: Al tocar, modificar, depurar o refactorizar cualquier pantalla o componente existente que tenga sombras/elevaciones o cards dentro de cards, es **OBLIGATORIO** aplanarlo al 100% y eliminar todo anidamiento de tarjetas en la misma intervención.


<p align="center">
  <a href="https://veez.cl">
    <img src="https://firebasestorage.googleapis.com/v0/b/veezdelivery.firebasestorage.app/o/veez-icon-for-light-background-client.png?alt=media&token=bc6717fc-122c-49f0-a4b4-bbf17d99ced3" alt="VeezDelivery Logo" width="180" />
  </a>
</p>

<h1 align="center">VeezDelivery PHP SDK 🐘</h1>

<p align="center">
  <b>SDK oficial en PHP (7.4 / 8.x) para la API REST de VeezDelivery</b><br>
  <i>La plataforma multi-país de logística express, entregas en el mismo día y última milla</i>
</p>

<p align="center">
  <a href="https://veez.cl">🌐 Sitio Web Oficial (veez.cl)</a> •
  <a href="https://docs.veez.cl">📚 Documentación de API (docs.veez.cl)</a>
</p>

---

## 🏢 Sobre VeezDelivery

**[VeezDelivery](https://veez.cl)** es la plataforma tecnológica multi-país de logística de última milla e intradiaria. Conecta e-commerce, comercios, pymes y restaurantes con nuestra flota de repartidores para realizar entregas ultra-rápidas con seguimiento GPS en vivo, confirmación de entrega (POD) y algoritmos inteligentes de cotización adaptados a la moneda y reglas de cada país.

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

echo "Despacho ID (Canónico): " . $order['booking_id'] . "\n"; // Ej: VZ-MXN5YS
echo "Código PIN de Entrega: " . $order['pin'] . "\n";          // Ej: 54321
echo "Enlace de Seguimiento: " . $order['tracking_url'] . "\n"; // Ej: https://rastreo.veez.cl/track/VZ-MXN5YS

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
