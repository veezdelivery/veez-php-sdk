<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/VeezApiException.php';
require_once __DIR__ . '/../src/VeezStatus.php';
require_once __DIR__ . '/../src/SentryReporter.php';
require_once __DIR__ . '/../src/Concerns/ManagesRecipients.php';
require_once __DIR__ . '/../src/VeezClient.php';

use VeezDelivery\VeezApiException;
use VeezDelivery\VeezClient;
use VeezDelivery\VeezStatus;

function assertTrue(bool $cond, string $message): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function assertSame($expected, $actual, string $message): void {
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message} (expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . ")\n");
        exit(1);
    }
}

// 1. Canonical statuses including PICKED_UP & return statuses
assertTrue(in_array('PICKED_UP', VeezClient::BOOKING_STATUSES, true), 'BOOKING_STATUSES includes PICKED_UP');
assertTrue(in_array('RETURN_ORIGIN_UNAVAILABLE', VeezClient::BOOKING_STATUSES, true), 'BOOKING_STATUSES includes RETURN_ORIGIN_UNAVAILABLE');
assertTrue(in_array('RETURN_DISPUTED', VeezClient::BOOKING_STATUSES, true), 'BOOKING_STATUSES includes RETURN_DISPUTED');
assertSame('PICKED_UP', VeezClient::normalizeBookingStatus('PICKEDUP'), 'normalizeBookingStatus maps PICKEDUP');
assertSame('COMPLETE', VeezClient::normalizeBookingStatus('DELIVERED'), 'normalizeBookingStatus maps DELIVERED');
assertTrue(VeezClient::isTerminalBookingStatus('COMPLETE'), 'COMPLETE is terminal');
assertTrue(!VeezClient::isTerminalBookingStatus('ACCEPTED'), 'ACCEPTED is not terminal');
assertTrue(VeezClient::isInTransitBookingStatus('PICKED_UP'), 'PICKED_UP is in-transit');

// 2. Webhook verification helpers
assertTrue(VeezClient::verifyWebhookBearer('Bearer vz_sec_abc', 'vz_sec_abc'), 'verifyWebhookBearer valid');
assertTrue(!VeezClient::verifyWebhookBearer('Bearer wrong', 'vz_sec_abc'), 'verifyWebhookBearer invalid');
$raw = '{"booking_id":"VZ-123","status":"ACCEPTED"}';
$sig = hash_hmac('sha256', $raw, 'vz_sec_abc');
assertTrue(VeezClient::verifyWebhookHmac($raw, 'sha256=' . $sig, 'vz_sec_abc'), 'verifyWebhookHmac valid hex');
assertTrue(!VeezClient::verifyWebhookHmac($raw, 'sha256=deadbeef', 'vz_sec_abc'), 'verifyWebhookHmac invalid');

// 3. VeezApiException structure
$ex = new VeezApiException('Invalid tax ID', 422, 'INVALID_OR_MISSING_RECIPIENT_TAX_ID', ['countryCode' => 'MX'], 'req_999');
assertSame(422, $ex->getStatusCode(), 'exception statusCode');
assertSame('INVALID_OR_MISSING_RECIPIENT_TAX_ID', $ex->getErrorCode(), 'exception errorCode');
assertSame('req_999', $ex->getRequestId(), 'exception requestId');
assertSame(['countryCode' => 'MX'], $ex->getDetails(), 'exception details');

// 4. VeezClient constructor & method parity
$threw = false;
try {
    new VeezClient('');
} catch (\InvalidArgumentException $e) {
    $threw = true;
}
assertTrue($threw, 'empty apiKey throws InvalidArgumentException');

$threwMissingSecret = false;
try {
    new VeezClient('vz_acc_global_123');
} catch (\InvalidArgumentException $e) {
    $threwMissingSecret = true;
}
assertTrue($threwMissingSecret, 'global vz_acc_ apiKey without apiSecret throws InvalidArgumentException');

$client = new VeezClient('vz_acc_global_123', 'https://api.veezdelivery.com/api/v1', false, null, 'https://shop.example.com', 'api', 'vz_sec_test_123', true, '1.1.2');
$expectedMethods = [
    'getShippingQuote', 'createOrder', 'getOrder', 'cancelOrder', 'deliverOrder', 'consolidateBatches',
    'getTrackingDetails', 'getMerchantProfile', 'listOrganizations', 'listWarehouses', 'listCarTypes',
    'updateMerchantSettings', 'activateConnection', 'listConnections', 'createConnection', 'updateConnection',
    'rotateConnectionKey', 'deleteConnection', 'listRecipients', 'getRecipient', 'upsertRecipient',
    'updateRecipient', 'deleteRecipient', 'deleteRecipientAddress', 'setDefaultRecipientAddress',
    'bulkDeleteRecipients', 'importRecipients', 'startRecipientImportJob', 'appendRecipientImportChunk',
    'getRecipientImportJob', 'dismissRecipientImportJob',
];
foreach ($expectedMethods as $method) {
    assertTrue(method_exists($client, $method), "VeezClient::{$method} exists");
}

// 5. Country-agnostic mathematical checksumAlgorithm validation
assertSame(11, count(VeezStatus::CHECKSUM_ALGORITHMS), '11 checksum algorithms');
assertTrue(VeezStatus::validateDeclarativeTaxId('11.111.111-1', ['checksumAlgorithm' => 'mod11_dv_k', 'formatType' => 'alphanumeric_hyphen', 'minLength' => 8, 'maxLength' => 9]), 'mod11_dv_k valid');
assertTrue(!VeezStatus::validateDeclarativeTaxId('11.111.111-2', ['checksumAlgorithm' => 'mod11_dv_k', 'formatType' => 'alphanumeric_hyphen', 'minLength' => 8, 'maxLength' => 9]), 'mod11_dv_k invalid');

echo "OK: VeezDelivery PHP SDK tests passed (" . count($expectedMethods) . " methods verified).\n";
