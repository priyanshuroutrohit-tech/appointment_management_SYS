<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/notifications.php';

function normalize_sms_phone(string $phone): string
{
    $phone = preg_replace('/[^0-9+]/', '', trim($phone));
    if ($phone === '') {
        return '';
    }
    if (str_starts_with($phone, '+')) {
        return $phone;
    }
    if (str_starts_with($phone, '00')) {
        return '+' . substr($phone, 2);
    }

    return SMS_API_COUNTRY_CODE . ltrim($phone, '0');
}

function send_custom_sms(string $phone, string $message): array
{
    if (SMS_API_URL === '') {
        return ['success' => false, 'error' => 'SMS API URL is not configured.'];
    }
    if (!function_exists('curl_init')) {
        return ['success' => false, 'error' => 'PHP cURL extension is required for SMS delivery.'];
    }

    $phone = normalize_sms_phone($phone);
    if ($phone === '') {
        return ['success' => false, 'error' => 'A valid phone number is required.'];
    }

    $payload = json_decode(SMS_API_EXTRA_FIELDS_JSON, true);
    if (!is_array($payload)) {
        return ['success' => false, 'error' => 'SMS_API_EXTRA_FIELDS_JSON is invalid.'];
    }
    $payload[SMS_API_PHONE_FIELD] = $phone;
    $payload[SMS_API_MESSAGE_FIELD] = $message;
    if (SMS_API_SENDER_FIELD !== '' && SMS_API_SENDER_VALUE !== '') {
        $payload[SMS_API_SENDER_FIELD] = SMS_API_SENDER_VALUE;
    }

    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    $extraHeaders = json_decode(SMS_API_EXTRA_HEADERS_JSON, true);
    if (!is_array($extraHeaders)) {
        return ['success' => false, 'error' => 'SMS_API_EXTRA_HEADERS_JSON is invalid.'];
    }
    foreach ($extraHeaders as $name => $value) {
        $headers[] = $name . ': ' . $value;
    }
    if (SMS_API_AUTH_HEADER_NAME !== '' && SMS_API_AUTH_HEADER_VALUE !== '') {
        $headers[] = SMS_API_AUTH_HEADER_NAME . ': ' . SMS_API_AUTH_HEADER_VALUE;
    }

    $curl = curl_init(SMS_API_URL);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => strtoupper(SMS_API_METHOD),
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => SMS_API_TIMEOUT,
        CURLOPT_TIMEOUT => SMS_API_TIMEOUT,
    ]);
    $response = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($response === false) {
        return ['success' => false, 'error' => 'SMS API request failed: ' . $curlError];
    }

    $successCodes = json_decode(SMS_API_SUCCESS_CODES_JSON, true);
    if (!is_array($successCodes)) {
        return ['success' => false, 'error' => 'SMS_API_SUCCESS_CODES_JSON is invalid.'];
    }
    if (!in_array($httpCode, array_map('intval', $successCodes), true)) {
        return [
            'success' => false,
            'error' => 'SMS API returned HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500),
        ];
    }

    return ['success' => true, 'error' => ''];
}
