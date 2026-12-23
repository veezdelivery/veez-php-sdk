<?php

namespace VeezDelivery;

/**
 * Constantes canónicas de estados de envío, códigos de fallo y verificación de webhooks.
 */
class VeezStatus {
    public const BOOKING_STATUSES = [
        'PAYMENT_PENDING',
        'SCHEDULED',
        'NEW',
        'ACCEPTED',
        'ARRIVED',
        'PICKED_UP',
        'STARTED',
        'REACHED',
        'COMPLETE',
        'RETURNING_TO_SENDER',
        'RETURN_ORIGIN_UNAVAILABLE',
        'RETURNED_TO_SENDER',
        'RETURN_DISPUTED',
        'FAILED_DELIVERY',
        'RESCHEDULED',
        'CANCELLED',
    ];

    public const TERMINAL_BOOKING_STATUSES = [
        'COMPLETE',
        'RETURNED_TO_SENDER',
        'CANCELLED',
    ];

    public const IN_TRANSIT_BOOKING_STATUSES = [
        'PICKED_UP',
        'STARTED',
        'REACHED',
        'RETURNING_TO_SENDER',
        'RETURN_ORIGIN_UNAVAILABLE',
    ];

    public const FAILURE_REASON_CODES = [
        'RECEIVER_ABSENT',
        'BAD_ADDRESS',
        'REJECTED_BY_RECEIVER',
        'ACCESS_DENIED',
        'PACKAGE_DAMAGED',
        'OTHER',
    ];

    private const LEGACY_MAP = [
        'PENDING_PAYMENT' => 'PAYMENT_PENDING',
        'PICKEDUP'        => 'PICKED_UP',
        'COMPLETED'       => 'COMPLETE',
        'DELIVERED'       => 'COMPLETE',
        'ENDED'           => 'COMPLETE',
    ];

    public static function normalize(string $status): string {
        $upper = strtoupper(trim($status));
        if ($upper === '') {
            return '';
        }
        return self::LEGACY_MAP[$upper] ?? $upper;
    }

    public static function isTerminal(string $status): bool {
        return in_array(self::normalize($status), self::TERMINAL_BOOKING_STATUSES, true);
    }

    public static function isInTransit(string $status): bool {
        return in_array(self::normalize($status), self::IN_TRANSIT_BOOKING_STATUSES, true);
    }

    public static function verifyWebhookBearer(?string $authorizationHeader, string $expectedSecret): bool {
        if (empty($authorizationHeader) || empty($expectedSecret)) {
            return false;
        }
        if (!preg_match('/^Bearer\s+(.+)$/i', trim($authorizationHeader), $matches)) {
            return false;
        }
        return hash_equals($expectedSecret, trim($matches[1]));
    }

    public static function verifyWebhookHmac(
        string $rawBody,
        ?string $signatureHeader,
        string $secret,
        bool $rawBase64 = false
    ): bool {
        if (empty($signatureHeader) || empty($secret)) {
            return false;
        }
        $provided = preg_replace('/^sha256=/i', '', trim($signatureHeader));
        $expected = $rawBase64
            ? base64_encode(hash_hmac('sha256', $rawBody, $secret, true))
            : hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $provided);
    }

    /**
     * Valida un documento de identidad/fiscal contra una regla declarativa recibida en `country_rules`
     * (sin regex libre; compatible con `digits`, `alphanumeric` y `alphanumeric_hyphen`).
     */
    public static function validateDeclarativeTaxId(string $value, array $scopeRule): bool {
        $raw = strtoupper(trim($value));
        if ($raw === '') {
            return false;
        }
        $format = strtolower((string) ($scopeRule['formatType'] ?? 'alphanumeric_hyphen'));
        $minLen = max(4, min(20, (int) ($scopeRule['minLength'] ?? 4)));
        $maxLen = max($minLen, min(24, (int) ($scopeRule['maxLength'] ?? 24)));

        if ($format === 'digits') {
            if (preg_match('/[^0-9.\s-]/', $raw)) {
                return false;
            }
            $clean = preg_replace('/\D+/', '', $raw);
            return strlen($clean) >= $minLen && strlen($clean) <= $maxLen && preg_match('/[1-9]/', $clean) === 1;
        }

        if ($format === 'alphanumeric') {
            if (preg_match('/[^A-Z0-9.\s]/', $raw)) {
                return false;
            }
            $clean = preg_replace('/[^A-Z0-9]/', '', $raw);
            return strlen($clean) >= $minLen && strlen($clean) <= $maxLen && !preg_match('/^0+$/', $clean);
        }

        if (preg_match('/[^A-Z0-9.\-\s\/]/', $raw)) {
            return false;
        }
        $clean = preg_replace('/[^A-Z0-9]/', '', $raw);
        return strlen($clean) >= $minLen && strlen($clean) <= $maxLen && !preg_match('/^0+$/', $clean);
    }
}
