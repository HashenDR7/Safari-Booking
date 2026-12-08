<?php

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../config/paypal.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Method not allowed.');
}

$user = current_user($pdo);

$bookingId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$user || !$bookingId || $bookingId < 1) {
    AppLogger::log('WARNING', 'Invalid payment checkout request.', [
        'booking_reference_present' => $bookingId !== null
    ]);
    http_response_code(400);
    exit('Invalid booking information.');
}

if (!defined('LKR_PER_USD') || LKR_PER_USD <= 0) {
    exit('PayPal exchange rate is not configured.');
}

try {

    // =========================================
    // 1. GET BOOKING INFORMATION
    // =========================================

    $stmt = $pdo->prepare("
        SELECT
            b.id,
            b.booking_reference,
            b.status,
            b.user_id,
            p.id AS payment_id,
            p.amount,
            p.currency,
            p.payment_status,
            p.expires_at,
            p.paypal_order_id,
            p.paypal_amount,
            p.paypal_currency
        FROM bookings b
        INNER JOIN payments p
            ON p.booking_id = b.id
        WHERE b.id = ?
          AND b.user_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $bookingId,
        $user['id']
    ]);

    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new RuntimeException(
            'Booking or payment record not found.'
        );
    }

    // =========================================
    // 2. VALIDATE BOOKING
    // =========================================

    if (
        $booking['status'] !== 'pending' ||
        $booking['payment_status'] !== 'pending'
    ) {
        throw new RuntimeException(
            'This booking is no longer available for payment.'
        );
    }

    if (
        empty($booking['expires_at']) ||
        strtotime($booking['expires_at']) <= time()
    ) {
        AppLogger::log('WARNING', 'Payment checkout rejected: booking payment session expired.', [
            'booking_id' => $bookingId
        ]);
        throw new RuntimeException(
            'Your booking payment has expired.'
        );
    }

    if ($booking['currency'] !== 'LKR') {
        throw new RuntimeException(
            'Invalid booking currency.'
        );
    }

    // =========================================
    // 3. CONVERT LKR TO USD
    // =========================================

    $lkrAmount = (float) $booking['amount'];

    if (!is_finite($lkrAmount) || $lkrAmount <= 0) {
        throw new RuntimeException(
            'Invalid booking amount.'
        );
    }

    $usdAmount = number_format(
        round($lkrAmount / LKR_PER_USD, 2),
        2,
        '.',
        ''
    );

    if (!is_numeric($usdAmount) || (float)$usdAmount <= 0) {
        throw new RuntimeException(
            'Invalid USD payment amount.'
        );
    }

    // =========================================
    // 4. PREPARE PAYPAL URLS
    // =========================================

    // =========================================
    // PREPARE PAYPAL RETURN AND CANCEL URLS
    // =========================================

//    TODO:need to add an base url a common one using 8080 as kaveesha host it in docker localhost
//    $baseUrl = 'http://localhost/safari-adventure-complete/safari-adventure';
    $baseUrl = 'http://localhost:8080';

    $returnUrl = $baseUrl . '/payments/payment-success.php';

    $cancelUrl = $baseUrl . '/payments/payment-cancel.php?id=' . $bookingId;

    // PayPal requires absolute URLs
    foreach ([$returnUrl, $cancelUrl] as $paymentUrl) {

        if (
            !filter_var($paymentUrl, FILTER_VALIDATE_URL) ||
            !in_array(
                strtolower((string)parse_url($paymentUrl, PHP_URL_SCHEME)),
                ['http', 'https'],
                true
            ) ||
            empty(parse_url($paymentUrl, PHP_URL_HOST))
        ) {
            throw new RuntimeException(
                'Invalid PayPal return or cancel URL: ' .
                    $paymentUrl
            );
        }
    }

    // =========================================
    // 5. REUSE EXISTING PAYPAL ORDER
    // =========================================

    if (!empty($booking['paypal_order_id'])) {

        $existingOrder = paypal_request(
            'GET',
            '/v2/checkout/orders/' .
                rawurlencode($booking['paypal_order_id'])
        );

        $existingAmount =
            $existingOrder['purchase_units'][0]['amount'] ?? [];

        $existingCurrency =
            $existingAmount['currency_code'] ?? '';

        $existingValue =
            $existingAmount['value'] ?? '';

        $existingStatus =
            $existingOrder['status'] ?? '';

        $sameAmount =
            $existingCurrency === 'USD' &&
            is_numeric($existingValue) &&
            number_format(
                (float)$existingValue,
                2,
                '.',
                ''
            ) === $usdAmount;

        if (
            $sameAmount &&
            in_array(
                $existingStatus,
                ['CREATED', 'PAYER_ACTION_REQUIRED'],
                true
            )
        ) {

            foreach ($existingOrder['links'] ?? [] as $link) {

                if (($link['rel'] ?? '') === 'approve') {

                    header('Location: ' . $link['href']);
                    exit;
                }
            }
        }

        // Old order cannot be reused
        $stmt = $pdo->prepare("
            UPDATE payments
            SET paypal_order_id = NULL,
                paypal_amount = NULL,
                paypal_currency = NULL
            WHERE id = ?
              AND payment_status = 'pending'
        ");

        $stmt->execute([
            $booking['payment_id']
        ]);
    }

    // =========================================
    // 6. CREATE PAYPAL ORDER
    // =========================================

    $orderData = [

        'intent' => 'CAPTURE',

        'purchase_units' => [
            [
                'amount' => [
                    'currency_code' => 'USD',
                    'value' => $usdAmount
                ]
            ]
        ],

        'application_context' => [
            'brand_name' => 'Ocean & River Adventures',
            'user_action' => 'PAY_NOW',
            'return_url' => $returnUrl,
            'cancel_url' => $cancelUrl
        ]
    ];

    // Debug information without exposing credentials
    error_log(
        'PayPal order request: ' .
            json_encode([
                'booking_id' => $bookingId,
                'amount' => $usdAmount,
                'currency' => 'USD',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl
            ])
    );

    $order = paypal_request(
        'POST',
        '/v2/checkout/orders',
        $orderData
    );

    // =========================================
    // 7. CHECK PAYPAL RESPONSE
    // =========================================

    if (empty($order['id'])) {
        throw new RuntimeException(
            'PayPal did not return an order ID.'
        );
    }

    $approvalUrl = null;

    foreach ($order['links'] ?? [] as $link) {

        if (($link['rel'] ?? '') === 'approve') {
            $approvalUrl = $link['href'];
            break;
        }
    }

    if (!$approvalUrl) {
        throw new RuntimeException(
            'PayPal approval URL was not returned.'
        );
    }

    // =========================================
    // 8. SAVE PAYPAL ORDER
    // =========================================

    $stmt = $pdo->prepare("
        UPDATE payments
        SET paypal_order_id = ?,
            paypal_amount = ?,
            paypal_currency = 'USD'
        WHERE id = ?
          AND payment_status = 'pending'
    ");

    $stmt->execute([
        $order['id'],
        $usdAmount,
        $booking['payment_id']
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            'Could not save PayPal order information.'
        );
    }

    // =========================================
    // 9. REDIRECT TO PAYPAL
    // =========================================

    AppLogger::log('INFO', 'PayPal checkout initiated.', [
        'booking_id' => $bookingId,
        'payment_id' => $booking['payment_id']
    ]);

    header('Location: ' . $approvalUrl);
    exit;
} catch (Throwable $e) {

    AppLogger::log('ERROR', 'PayPal checkout request failed.', [
        'exception' => get_class($e),
        'reason' => $e->getMessage(),
        'booking_id' => $bookingId
    ]);

    error_log(
        'PayPal checkout error: ' .
            $e->getMessage()
    );

    http_response_code(500);

    exit('PayPal checkout error: ' .
        e($e->getMessage()));
}
