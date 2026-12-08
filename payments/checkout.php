<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../config/paypal.php';

require_login();
$user = current_user($pdo);
$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$user || !$bookingId || $bookingId < 1) {
    http_response_code(400);
    exit('Invalid booking information.');
}
if (!defined('LKR_PER_USD') || LKR_PER_USD <= 0) {
    exit('PayPal exchange rate is not configured.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT b.id, b.booking_reference, b.user_id, b.slot_id, b.people, b.status, tt.name AS tour_name, tt.slug AS tour_slug FROM bookings b INNER JOIN tour_slots s ON s.id = b.slot_id JOIN tour_types tt ON tt.id = s.tour_type_id WHERE b.id = ? AND b.user_id = ? FOR UPDATE");
    $stmt->execute([$bookingId, $user['id']]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$booking) throw new RuntimeException('Booking not found or access denied.');

    $stmt = $pdo->prepare("SELECT * FROM tour_slots WHERE id = ? FOR UPDATE");
    $stmt->execute([$booking['slot_id']]);

    $stmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC FOR UPDATE");
    $stmt->execute([$bookingId]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($booking['status'] !== 'pending') throw new RuntimeException('This booking is no longer available for payment.');
    foreach ($payments as $payment) {
        if ($payment['payment_status'] === 'completed') throw new RuntimeException('This booking has already been paid successfully.');
    }
    if (!$payments) throw new RuntimeException('No payment record exists for this booking.');

    $latest = $payments[0];
    $expiresAt = $latest['expires_at'];
    if (empty($expiresAt) || strtotime($expiresAt) <= time()) {
        $stmt = $pdo->prepare("UPDATE tour_slots SET booked_count = GREATEST(booked_count - ?, 0) WHERE id = ?");
        $stmt->execute([(int)$booking['people'], (int)$booking['slot_id']]);
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$bookingId]);
        $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE booking_id = ? AND payment_status IN ('pending', 'processing')");
        $stmt->execute([$bookingId]);
        $pdo->commit();
        throw new RuntimeException('Your booking reservation has expired. Please create a new booking.');
    }

    $canonical = null;
    foreach (array_reverse($payments) as $payment) {
        if ((float)$payment['amount'] > 0) { $canonical = $payment; break; }
    }
    $paymentCurrency = strtoupper((string)$canonical['currency']);
    $paymentAmount = (float)$canonical['amount'];
    if ($paymentAmount <= 0) throw new RuntimeException('Invalid booking amount.');

    if ($paymentCurrency === 'LKR') {
        $lkrAmount = $paymentAmount;
        $usdAmount = number_format(round($lkrAmount / LKR_PER_USD, 2), 2, '.', '');
    } elseif ($paymentCurrency === 'USD') {
        $usdAmount = number_format($paymentAmount, 2, '.', '');
    } else {
        throw new RuntimeException('Invalid booking currency.');
    }
    if (!is_numeric($usdAmount) || (float)$usdAmount <= 0) throw new RuntimeException('Invalid PayPal payment amount.');

    $reusePaymentId = null;
    $createPaymentId = null;
    if ($latest['payment_status'] === 'pending' && !empty($latest['paypal_order_id'])) {
        $reusePaymentId = (int)$latest['id'];
    } elseif ($latest['payment_status'] === 'processing' && empty($latest['paypal_order_id'])) {
        throw new RuntimeException('A PayPal checkout is already being prepared. Please retry shortly.');
    } else {
        if ($latest['payment_status'] === 'pending' && empty($latest['paypal_order_id'])) {
            $createPaymentId = (int)$latest['id'];
            $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'processing' WHERE id = ? AND payment_status = 'pending'");
            $stmt->execute([$createPaymentId]);
        } else {
            $attemptId = 'ATT-' . bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("INSERT INTO payments (booking_id, payment_provider, attempt_id, amount, currency, payment_status, expires_at) VALUES (?, 'paypal', ?, ?, ?, 'processing', ?)");
            $stmt->execute([$bookingId, $attemptId, $paymentAmount, $paymentCurrency, $expiresAt]);
            $createPaymentId = (int)$pdo->lastInsertId();
        }
    }
    $pdo->commit();

    $baseUrl = 'http://localhost:8080';
    $returnUrl = $baseUrl . '/payments/payment-success.php';
    $cancelUrl = $baseUrl . '/payments/payment-cancel.php?id=' . $bookingId;

    if ($reusePaymentId) {
        $canReuse = false;
        try {
            $orderId = $latest['paypal_order_id'];
            $existingOrder = paypal_request('GET', '/v2/checkout/orders/' . rawurlencode($orderId));
            $amount = $existingOrder['purchase_units'][0]['amount'] ?? [];
            $sameAmount = ($amount['currency_code'] ?? '') === 'USD'
                && is_numeric($amount['value'] ?? null)
                && number_format((float)$amount['value'], 2, '.', '') === $usdAmount;
            if ($sameAmount && in_array($existingOrder['status'] ?? '', ['CREATED', 'PAYER_ACTION_REQUIRED'], true)) {
                foreach ($existingOrder['links'] ?? [] as $link) {
                    if (($link['rel'] ?? '') === 'approve') {
                        header('Location: ' . $link['href']);
                        exit;
                    }
                }
            }
        } catch (Throwable $reuseError) {
            AppLogger::log('WARNING', 'Existing PayPal order could not be reused.', ['booking_id' => $bookingId]);
        }

        $pdo->prepare("UPDATE payments SET payment_status = 'cancelled' WHERE id = ?")
            ->execute([$reusePaymentId]);
        $attemptId = 'ATT-' . bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("INSERT INTO payments (booking_id, payment_provider, attempt_id, amount, currency, payment_status, expires_at) VALUES (?, 'paypal', ?, ?, ?, 'processing', ?)");
        $stmt->execute([$bookingId, $attemptId, $paymentAmount, $paymentCurrency, $expiresAt]);
        $createPaymentId = (int)$pdo->lastInsertId();
    }

    $orderData = [
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => $booking['booking_reference'],
            'custom_id' => (string)$bookingId,
            'description' => 'Ocean & River Adventures booking',
            'amount' => ['currency_code' => 'USD', 'value' => $usdAmount]
        ]],
        'application_context' => [
            'brand_name' => 'Ocean & River Adventures',
            'user_action' => 'PAY_NOW',
            'return_url' => $returnUrl,
            'cancel_url' => $cancelUrl
        ]
    ];

    $order = paypal_request('POST', '/v2/checkout/orders', $orderData);
    if (empty($order['id'])) throw new RuntimeException('PayPal did not return an order ID.');

    $approvalUrl = null;
    foreach ($order['links'] ?? [] as $link) {
        if (($link['rel'] ?? '') === 'approve') { $approvalUrl = $link['href']; break; }
    }
    if (!$approvalUrl) throw new RuntimeException('PayPal approval URL was not returned.');

    $stmt = $pdo->prepare("UPDATE payments SET paypal_order_id = ?, paypal_amount = ?, paypal_currency = 'USD', payment_status = 'pending', updated_at = NOW() WHERE id = ? AND payment_status = 'processing'");
    $stmt->execute([$order['id'], $usdAmount, $createPaymentId]);

    AppLogger::log('INFO', 'PayPal checkout initiated for a booking payment attempt.', [
        'booking_id' => $bookingId,
        'payment_id' => $createPaymentId
    ]);
    header('Location: ' . $approvalUrl);
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    AppLogger::log('WARNING', 'PayPal checkout could not be started.', [
        'exception' => get_class($e),
        'reason' => $e->getMessage(),
        'booking_id' => $bookingId
    ]);
    http_response_code(400);
    exit(e($e->getMessage()));
}
