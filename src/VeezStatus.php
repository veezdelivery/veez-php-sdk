<?php

namespace VeezDelivery;

/**
 * Constantes canónicas de estados de envío, validación declarativa agnóstica (`checksumAlgorithm`) y webhooks.
 */
class VeezStatus {
    public const BOOKING_STATUSES = [
        'PAYMENT_PENDING', 'SCHEDULED', 'NEW', 'ACCEPTED', 'ARRIVED', 'PICKED_UP',
        'STARTED', 'REACHED', 'COMPLETE', 'RETURNING_TO_SENDER', 'RETURN_ORIGIN_UNAVAILABLE',
        'RETURNED_TO_SENDER', 'RETURN_DISPUTED', 'FAILED_DELIVERY', 'RESCHEDULED', 'CANCELLED',
    ];

    public const TERMINAL_BOOKING_STATUSES = ['COMPLETE', 'RETURNED_TO_SENDER', 'CANCELLED'];

    public const IN_TRANSIT_BOOKING_STATUSES = [
        'PICKED_UP', 'STARTED', 'REACHED', 'RETURNING_TO_SENDER', 'RETURN_ORIGIN_UNAVAILABLE',
    ];

    public const FAILURE_REASON_CODES = [
        'RECEIVER_ABSENT', 'BAD_ADDRESS', 'REJECTED_BY_RECEIVER', 'ACCESS_DENIED', 'PACKAGE_DAMAGED', 'OTHER',
    ];

    public const CHECKSUM_ALGORITHMS = [
        'none', 'mod11_dv_k', 'mod11_weights_5432765432', 'mod11_weights_41_3',
        'mod11_double_11', 'mod11_double_14', 'mod10_weights_2987634',
        'mod11_weights_43298765432', 'mod23_alpha', 'mod10_entity_alnum', 'alnum_date_yymmdd',
    ];

    private const ALPHA_MOD23_TABLE = 'TRWAGMYFPDXBNJZSQVHLCKE';
    private const ENTITY_MOD10_LETTERS = 'JABCDEFGHI';

    private const LEGACY_MAP = [
        'PENDING_PAYMENT' => 'PAYMENT_PENDING',
        'PICKEDUP'        => 'PICKED_UP',
        'COMPLETED'       => 'COMPLETE',
        'DELIVERED'       => 'COMPLETE',
        'ENDED'           => 'COMPLETE',
    ];

    public static function normalize(string $status): string {
        $upper = strtoupper(trim($status));
        return $upper === '' ? '' : (self::LEGACY_MAP[$upper] ?? $upper);
    }

    public static function isTerminal(string $status): bool {
        return in_array(self::normalize($status), self::TERMINAL_BOOKING_STATUSES, true);
    }

    public static function isInTransit(string $status): bool {
        return in_array(self::normalize($status), self::IN_TRANSIT_BOOKING_STATUSES, true);
    }

    public static function verifyWebhookBearer(?string $authorizationHeader, string $expectedSecret): bool {
        if (empty($authorizationHeader) || empty($expectedSecret)) return false;
        if (!preg_match('/^Bearer\s+(.+)$/i', trim($authorizationHeader), $matches)) return false;
        return hash_equals($expectedSecret, trim($matches[1]));
    }

    public static function verifyWebhookHmac(
        string $rawBody,
        ?string $signatureHeader,
        string $secret,
        bool $rawBase64 = false
    ): bool {
        if (empty($signatureHeader) || empty($secret)) return false;
        $provided = preg_replace('/^sha256=/i', '', trim($signatureHeader));
        $expected = $rawBase64
            ? base64_encode(hash_hmac('sha256', $rawBody, $secret, true))
            : hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $provided);
    }

    private static function checkPrefixes(string $clean, array $scopeRule): bool {
        if (!empty($scopeRule['allowedPrefixes']) && is_array($scopeRule['allowedPrefixes'])) {
            $ok = false;
            foreach ($scopeRule['allowedPrefixes'] as $p) {
                if ($p !== '' && strpos($clean, strtoupper((string) $p)) === 0) { $ok = true; break; }
            }
            if (!$ok) return false;
        }
        if (!empty($scopeRule['disallowedPrefixes']) && is_array($scopeRule['disallowedPrefixes'])) {
            foreach ($scopeRule['disallowedPrefixes'] as $p) {
                if ($p !== '' && strpos($clean, strtoupper((string) $p)) === 0) return false;
            }
        }
        return true;
    }

    private static function isValidYymmdd(string $str): bool {
        if (!preg_match('/^\d{6}$/', $str)) return false;
        $mm = (int) substr($str, 2, 2);
        $dd = (int) substr($str, 4, 2);
        $days = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        return $mm >= 1 && $mm <= 12 && $dd >= 1 && $dd <= $days[$mm - 1];
    }

    /**
     * Valida un documento de identidad/fiscal contra `country_rules` usando `checksumAlgorithm` puro (cero ISO fijos).
     */
    public static function validateDeclarativeTaxId(string $value, array $scopeRule): bool {
        $raw = strtoupper(trim($value));
        if ($raw === '') return false;
        $algo = strtolower(trim((string) ($scopeRule['checksumAlgorithm'] ?? 'none')));
        $fmt  = strtolower((string) ($scopeRule['formatType'] ?? 'alphanumeric_hyphen'));
        $min  = max(4, min(20, (int) ($scopeRule['minLength'] ?? 4)));
        $max  = max($min, min(24, (int) ($scopeRule['maxLength'] ?? 24)));
        $d    = preg_replace('/\D+/', '', $raw);
        $a    = preg_replace('/[^A-Z0-9]/', '', $raw);

        if ($algo === 'mod11_dv_k') {
            if (preg_match('/[^0-9K.\-\s]/', $raw)) return false;
            $c = preg_replace('/[^0-9K]/', '', $raw);
            if (strlen($c) < 2 || strlen($c) > 9) return false;
            $body = substr($c, 0, -1);
            if (!ctype_digit($body) || (int) $body === 0) return false;
            $sum = 0; $mul = 2;
            for ($i = strlen($body) - 1; $i >= 0; $i--) {
                $sum += ((int) $body[$i]) * $mul;
                $mul = $mul === 7 ? 2 : $mul + 1;
            }
            $rem = 11 - ($sum % 11);
            $exp = $rem === 11 ? '0' : ($rem === 10 ? 'K' : (string) $rem);
            return substr($c, -1) === $exp;
        }
        if ($algo === 'mod11_weights_5432765432') {
            if (preg_match('/[^0-9.\-\s]/', $raw)) return false;
            $shortMax = isset($scopeRule['allowShortDigitsUpTo']) ? (int) $scopeRule['allowShortDigitsUpTo'] : 0;
            if ($shortMax > 0 && strlen($d) >= $min && strlen($d) <= $shortMax) return (int) $d > 0;
            if (strlen($d) !== 11 || !self::checkPrefixes($d, $scopeRule)) return false;
            $w = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2]; $sum = 0;
            for ($i = 0; $i < 10; $i++) $sum += ((int) $d[$i]) * $w[$i];
            $rem1 = isset($scopeRule['rem1Digit']) ? (int) $scopeRule['rem1Digit'] : ($fmt === 'alphanumeric_hyphen' ? 9 : 0);
            if ($rem1 === 0) {
                $diff = 11 - ($sum % 11);
                return ($diff === 10 ? 0 : ($diff === 11 ? 1 : $diff)) === (int) $d[10];
            }
            $rem = $sum % 11;
            return ($rem === 0 ? 0 : ($rem === 1 ? $rem1 : 11 - $rem)) === (int) $d[10];
        }
        if ($algo === 'mod11_weights_41_3') {
            if (preg_match('/[^0-9.\-\s]/', $raw) || strlen($d) !== 10 || !self::checkPrefixes($d, $scopeRule)) return false;
            $w = [41, 37, 29, 23, 19, 17, 13, 7, 3]; $sum = 0;
            for ($i = 0; $i < 9; $i++) $sum += ((int) $d[$i]) * $w[$i];
            $rem = $sum % 11;
            return ($rem <= 1 ? $rem : 11 - $rem) === (int) $d[9];
        }
        if ($algo === 'mod11_double_11') {
            if (preg_match('/[^0-9.\-\s]/', $raw) || strlen($d) !== 11 || preg_match('/^(\d)\1{10}$/', $d) || !self::checkPrefixes($d, $scopeRule)) return false;
            $s1 = 0; $s2 = 0;
            for ($i = 0; $i < 9; $i++) $s1 += ((int) $d[$i]) * (10 - $i);
            for ($i = 0; $i < 10; $i++) $s2 += ((int) $d[$i]) * (11 - $i);
            $r1 = ($s1 * 10) % 11; $r2 = ($s2 * 10) % 11;
            return ($r1 === 10 ? 0 : $r1) === (int) $d[9] && ($r2 === 10 ? 0 : $r2) === (int) $d[10];
        }
        if ($algo === 'mod11_double_14') {
            if (preg_match('/[^0-9.\-\s\/]/', $raw) || strlen($d) !== 14 || preg_match('/^(\d)\1{13}$/', $d) || !self::checkPrefixes($d, $scopeRule)) return false;
            $w1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]; $w2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
            $s1 = 0; $s2 = 0;
            for ($i = 0; $i < 12; $i++) $s1 += ((int) $d[$i]) * $w1[$i];
            for ($i = 0; $i < 13; $i++) $s2 += ((int) $d[$i]) * $w2[$i];
            return ($s1 % 11 < 2 ? 0 : 11 - ($s1 % 11)) === (int) $d[12] && ($s2 % 11 < 2 ? 0 : 11 - ($s2 % 11)) === (int) $d[13];
        }
        if ($algo === 'mod10_weights_2987634') {
            if (preg_match('/[^0-9.\-\s]/', $raw) || strlen($d) < 7 || strlen($d) > 8 || (int) $d === 0 || !self::checkPrefixes($d, $scopeRule)) return false;
            $p = str_pad($d, 8, '0', STR_PAD_LEFT);
            $w = [2, 9, 8, 7, 6, 3, 4]; $sum = 0;
            for ($i = 0; $i < 7; $i++) $sum += ((int) $p[$i]) * $w[$i];
            return ((10 - ($sum % 10)) % 10) === (int) $p[7];
        }
        if ($algo === 'mod11_weights_43298765432') {
            $dept = (int) substr($d, 0, 2);
            if (preg_match('/[^0-9.\-\s]/', $raw) || strlen($d) !== 12 || $dept < 1 || $dept > 21 || substr($d, 2, 6) === '000000' || substr($d, 8, 2) !== '00' || !self::checkPrefixes($d, $scopeRule)) return false;
            $w = [4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]; $sum = 0;
            for ($i = 0; $i < 11; $i++) $sum += ((int) $d[$i]) * $w[$i];
            $rem = $sum % 11;
            return $rem !== 1 && ($rem === 0 ? 0 : 11 - $rem) === (int) $d[11];
        }
        if ($algo === 'mod23_alpha') {
            if (!preg_match('/^([0-9]{8}|[XYZ][0-9]{7})[A-Z]$/', $a) || !self::checkPrefixes($a, $scopeRule)) return false;
            $mapped = strtr(substr($a, 0, 1), ['X' => '0', 'Y' => '1', 'Z' => '2']) . substr($a, 1);
            return self::ALPHA_MOD23_TABLE[((int) substr($mapped, 0, 8)) % 23] === $mapped[8];
        }
        if ($algo === 'mod10_entity_alnum') {
            if (!preg_match('/^[ABCDEFGHJNPQRSUVW]\d{7}[0-9A-J]$/', $a) || !self::checkPrefixes($a, $scopeRule)) return false;
            $sum = 0;
            for ($i = 0; $i < 7; $i++) {
                $n = (int) $a[$i + 1];
                $sum += ($i % 2 === 1) ? $n : ((int) floor(($n * 2) / 10)) + (($n * 2) % 10);
            }
            $cd = (10 - ($sum % 10)) % 10;
            $cl = self::ENTITY_MOD10_LETTERS[$cd];
            if (strpos('KPQRSNW', $a[0]) !== false) return $a[8] === $cl;
            if (strpos('ABEH', $a[0]) !== false) return $a[8] === (string) $cd;
            return $a[8] === (string) $cd || $a[8] === $cl;
        }
        if ($algo === 'alnum_date_yymmdd') {
            $c = preg_replace('/[^A-Z0-9Ñ&]/u', '', $raw);
            if (!self::checkPrefixes($c, $scopeRule)) return false;
            if ($min === 12 && $max === 12) return preg_match('/^[A-Z&Ñ]{3}\d{6}[A-Z0-9]{3}$/u', $c) === 1 && self::isValidYymmdd(substr($c, 3, 6));
            if (preg_match('/^[A-Z&Ñ]{4}\d{6}[A-Z0-9]{3}$/u', $c) === 1) return self::isValidYymmdd(substr($c, 4, 6));
            return $max >= 18 && preg_match('/^[A-Z]{4}\d{6}[HMX][A-Z]{5}[A-Z0-9]\d$/', $c) === 1 && self::isValidYymmdd(substr($c, 4, 6));
        }
        if (!empty($scopeRule['hyphenGroups']) && is_array($scopeRule['hyphenGroups'])) {
            $expected = array_sum(array_map('intval', $scopeRule['hyphenGroups']));
            if (preg_match('/[^0-9.\-\s]/', $raw) || strlen($d) !== $expected || !preg_match('/[1-9]/', $d)) return false;
            $offset = 0;
            foreach ($scopeRule['hyphenGroups'] as $size) {
                $sz = (int) $size;
                if ($sz > 0 && preg_match('/^0+$/', substr($d, $offset, $sz))) return false;
                $offset += $sz;
            }
            return self::checkPrefixes($d, $scopeRule);
        }
        if ($fmt === 'digits') {
            return !preg_match('/[^0-9.\s-]/', $raw) && strlen($d) >= $min && strlen($d) <= $max && preg_match('/[1-9]/', $d) === 1 && self::checkPrefixes($d, $scopeRule);
        }
        if ($fmt === 'alphanumeric') {
            return !preg_match('/[^A-Z0-9.\s]/', $raw) && strlen($a) >= $min && strlen($a) <= $max && !preg_match('/^0+$/', $a) && self::checkPrefixes($a, $scopeRule);
        }
        return !preg_match('/[^A-Z0-9.\-\s\/]/', $raw) && strlen($a) >= $min && strlen($a) <= $max && !preg_match('/^0+$/', $a) && self::checkPrefixes($a, $scopeRule);
    }

    public static function validateCountryTaxId(string $value, array $countryRules): bool {
        $okPersonal = !empty($countryRules['personal']) && is_array($countryRules['personal']) && self::validateDeclarativeTaxId($value, $countryRules['personal']);
        $okCompany  = !empty($countryRules['company']) && is_array($countryRules['company']) && self::validateDeclarativeTaxId($value, $countryRules['company']);
        return $okPersonal || $okCompany;
    }
}
