<?php
// declare(strict_types=1);

// PayPal Sandbox credentials
define('PAYPAL_CLIENT_ID', 'BAAA0wZ89M0xAJ0nqtWFkjK-ECg6rJWEbQKvQetcrJxoYJ6n-qVJlt56Ayfhr2ZvDtZEZhNOtvlPbM0aHE');
define('PAYPAL_SECRET', 'EE8kcanjw-pbWwZdFTXNDq6MvCfoQx8oWGavAnKmn0kOKgxvLXZH1GnnXVyTLScRo3pDx4fWWTFGN8Wm');

// PayPal Sandbox API
define(
    'PAYPAL_BASE_URL',
    'https://api-m.sandbox.paypal.com'
);

// Exchange rate (example only)
// Rs. 300 = 1 USD
define('LKR_PER_USD', 300.00);


// =====================================
// GET PAYPAL ACCESS TOKEN
// =====================================

function get_paypal_access_token(): string
{
    $ch = curl_init(
        PAYPAL_BASE_URL . '/v1/oauth2/token'
    );

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD =>
            PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET,

        CURLOPT_POST => true,

        CURLOPT_POSTFIELDS =>
            'grant_type=client_credentials',

        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Accept-Language: en_US'
        ],

        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        AppLogger::log('ERROR', 'PayPal access token request failed.', [
            'reason' => $curlError,
            'http_status' => $httpCode
        ]);
        throw new RuntimeException(
            'PayPal connection failed: ' . $curlError
        );
    }

    $result = json_decode($response, true);

    if (
        $httpCode !== 200 ||
        empty($result['access_token'])
    ) {
        AppLogger::log('Error','Paypal token response: '.$response );

        throw new RuntimeException(
            'Could not get PayPal access token. HTTP ' . $httpCode
        );
    }

    return $result['access_token'];
}


// =====================================
// PAYPAL REQUEST FUNCTION
// =====================================

function paypal_request(
    string $method,
    string $endpoint,
    ?array $data = null
): array {

    $accessToken = get_paypal_access_token();
    $url = PAYPAL_BASE_URL . $endpoint;

    $ch = curl_init($url);

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Bearer ' . $accessToken,
        'Prefer: return=representation'
    ];

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30
    ];

    if ($data !== null) {
        $jsonData = json_encode(
            $data,
            JSON_THROW_ON_ERROR
        );

        $options[CURLOPT_POSTFIELDS] = $jsonData;
    }

    curl_setopt_array($ch, $options);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        AppLogger::log('ERROR', 'PayPal API request failed.', [
            'method' => $method,
            'reason' => $curlError,
            'http_status' => $httpCode
        ]);
        throw new RuntimeException(
            'PayPal connection error: ' . $curlError
        );
    }

    $result = json_decode($response, true);

    if (!is_array($result)) {
        throw new RuntimeException(
            'Invalid PayPal response. HTTP ' . $httpCode .
            '. Response: ' . $response
        );
    }

    if ($httpCode < 200 || $httpCode >= 300) {

        AppLogger::log('Error','PayPal HTTP Error: ', $response);

        $details = $result['details'] ?? [];

        $errorMessage = $result['message']
            ?? 'Unknown PayPal error';

        foreach ($details as $detail) {
            $errorMessage .= ' | Issue: ' .
                ($detail['issue'] ?? 'Unknown');

            $errorMessage .= ' | Description: ' .
                ($detail['description'] ?? 'No description');
        }

        throw new RuntimeException(
            'PayPal HTTP ' . $httpCode . ': ' . $errorMessage
        );
    }

    return $result;
}