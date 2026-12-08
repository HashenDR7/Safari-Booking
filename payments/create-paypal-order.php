<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../config/paypal.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf();

$user = current_user($pdo);
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$user || !$bookingId) {
    redirect('index.php');
}

$stmt = $pdo->prepare("
    SELECT b.id, b.booking_reference, b.status,
           p.amount, p.currency, p.payment_status,
           p.expires_at, p.paypal_order_id
    FROM bookings b
    INNER JOIN payments p ON p.booking_id = b.id
    WHERE b.id = ? AND b.user_id = ?
    LIMIT 1
");
$stmt->execute([$bookingId, $user['id']]);
$booking = $stmt->fetch();

if (
    !$booking ||
    $booking['status'] !== 'pending' ||
    $booking['payment_status'] !== 'pending' ||
    strtotime($booking['expires_at']) <= time()
) {
    exit('This booking is no longer available for payment.');
}

try {
    // Reuse an existing PayPal order if one was already created.
    if (!empty($booking['paypal_order_id'])) {
        $order = paypal_request(
            'GET',
            '/v2/checkout/orders/' . rawurlencode($booking['paypal_order_id'])
        );

        if (in_array($order['status'] ?? '', ['CREATED', 'PAYER_ACTION_REQUIRED'])) {
            foreach ($order['links'] ?? [] as $link) {
                if (($link['rel'] ?? '') === 'approve') {
                    header('Location: ' . $link['href']);
                    exit;
                }
            }
        }

        throw new Exception('Previous PayPal order cannot be reused. Please contact support.');
    }

    $amount = number_format((float)$booking['amount'], 2, '.', '');

    $order = paypal_request('POST', '/v2/checkout/orders', [
        'intent' => 'CAPTURE',

        'purchase_units' => [[
            'reference_id' => $booking['booking_reference'],
            'custom_id' => (string)$bookingId,
            'description' => 'Ocean & River Adventures booking',
            'amount' => [
                'currency_code' => 'USD',
                'value' => $amount
            ]
        ]],

//        'payment_source' => [
//            'paypal' => [
//                'experience_context' => [
//                    'return_url' => url('payments/payment-success.php'),
//                    'cancel_url' => url('payments/payment-cancel.php?id=' . $bookingId),
//                    'user_action' => 'PAY_NOW'
//                ]
//            ]
//        ]

        'payment_source' => [
        'paypal' => [
            'experience_context' => [
                'return_url' => 'http://localhost:8080/payments/payment-success.php',
                'cancel_url' => 'http://localhost:8080/payments/payment-cancel.php?id=' . urlencode((string) $bookingId),
                'user_action' => 'PAY_NOW'
            ]
        ]
    ]

    ]);
    AppLogger::log('INFO', 'PayPal redirect URLs configured.', [
        'return_url' => 'http://localhost:8080/payments/payment-success.php',
        'cancel_url' => 'http://localhost:8080/payments/payment-cancel.php?id=' . $bookingId
    ]);
    if (empty($order['id'])) {
        throw new Exception('PayPal did not return an order ID.');
    }

    $stmt = $pdo->prepare("
        UPDATE payments
        SET paypal_order_id = ?
        WHERE booking_id = ? AND payment_status = 'pending'
    ");
    $stmt->execute([$order['id'], $bookingId]);

    foreach ($order['links'] ?? [] as $link) {
        if (($link['rel'] ?? '') === 'approve') {
            header('Location: ' . $link['href']);
            exit;
        }
    }

    throw new Exception('PayPal approval link was not returned.');
} catch (Throwable $e) {

    AppLogger::log('Warning','Paypal order creation: '.$e->getMessage());

    http_response_code(500);

    echo '<h3>PayPal Debug Information</h3>';
    echo '<p>' . e($e->getMessage()) . '</p>';
}
// } catch (Throwable $e) {
//     error_log('PayPal order creation: ' . $e->getMessage());
//     http_response_code(500);
//     exit('Could not start PayPal checkout. Please try again or contact support.');
// }
