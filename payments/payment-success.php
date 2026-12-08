<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../config/paypal.php';

require_login();
$user = current_user($pdo);
$orderId = trim($_GET['token'] ?? '');

if (!$user || $orderId === '') {
    http_response_code(400);
    exit('Invalid payment request.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT b.id, b.booking_reference, b.user_id, b.slot_id, b.customer_name, b.email, b.people, b.status, tt.name AS tour_name, s.tour_date, p.id AS payment_id, p.amount, p.currency, p.payment_status, p.expires_at, p.paypal_order_id FROM bookings b INNER JOIN tour_slots s ON s.id = b.slot_id INNER JOIN tour_types tt ON tt.id = s.tour_type_id INNER JOIN payments p ON p.booking_id = b.id WHERE p.paypal_order_id = ? AND b.user_id = ? ORDER BY p.id DESC LIMIT 1 FOR UPDATE");
    $stmt->execute([$orderId, $user['id']]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) throw new RuntimeException('Payment attempt not found or access denied.');

    if ($booking['payment_status'] === 'completed') {
        $pdo->commit();
        $_SESSION['last_booking_id'] = (int)$booking['id'];
        redirect('booking/booking-success.php');
    }

    if ($booking['status'] !== 'pending' || !in_array($booking['payment_status'], ['pending', 'processing'], true)) {
        throw new RuntimeException('This payment is no longer awaiting capture.');
    }

    $stmt = $pdo->prepare("SELECT id FROM payments WHERE booking_id = ? AND payment_status = 'completed' LIMIT 1 FOR UPDATE");
    $stmt->execute([$booking['id']]);
    if ($stmt->fetch()) {
        $pdo->commit();
        $_SESSION['last_booking_id'] = (int)$booking['id'];
        redirect('booking/booking-success.php');
    }

    $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'processing' WHERE id = ? AND payment_status IN ('pending', 'processing')");
    $stmt->execute([$booking['payment_id']]);
    $pdo->commit();

    $capture = paypal_request('POST', '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture', null);
    if (($capture['status'] ?? '') !== 'COMPLETED') throw new RuntimeException('PayPal has not completed this payment.');

    $purchase = $capture['purchase_units'][0] ?? [];
    $captureDetails = $purchase['payments']['captures'][0] ?? [];
    $capturedAmount = $captureDetails['amount'] ?? [];
    if (($purchase['custom_id'] ?? '') !== (string)$booking['id']) throw new RuntimeException('PayPal payment belongs to a different booking.');

    if ($booking['currency'] === 'LKR') {
        $expectedAmount = number_format(round((float)$booking['amount'] / LKR_PER_USD, 2), 2, '.', '');
    } else {
        $expectedAmount = number_format((float)$booking['amount'], 2, '.', '');
    }

    if (($capturedAmount['currency_code'] ?? '') !== 'USD'
        || number_format((float)($capturedAmount['value'] ?? 0), 2, '.', '') !== $expectedAmount
        || ($captureDetails['status'] ?? '') !== 'COMPLETED'
        || empty($captureDetails['id'])) {
        throw new RuntimeException('PayPal payment details could not be verified.');
    }

    $captureId = $captureDetails['id'];

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT b.id, b.slot_id, b.people, b.status, p.id AS payment_id, p.payment_status, p.expires_at FROM bookings b INNER JOIN payments p ON p.booking_id = b.id WHERE b.id = ? AND b.user_id = ? AND p.id = ? FOR UPDATE");
    $stmt->execute([$booking['id'], $user['id'], $booking['payment_id']]);
    $locked = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$locked) throw new RuntimeException('Payment record could not be locked.');

    $stmt = $pdo->prepare("SELECT id FROM payments WHERE booking_id = ? AND payment_status = 'completed' LIMIT 1 FOR UPDATE");
    $stmt->execute([$booking['id']]);
    $alreadySucceeded = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($alreadySucceeded) {
        $pdo->commit();
        $_SESSION['last_booking_id'] = (int)$booking['id'];
        redirect('booking/booking-success.php');
    }

    if ($locked['status'] !== 'pending') throw new RuntimeException('This booking is no longer pending.');
    if (empty($locked['expires_at']) || strtotime($locked['expires_at']) <= time()) {
        $stmt = $pdo->prepare("SELECT id FROM tour_slots WHERE id = ? FOR UPDATE");
        $stmt->execute([$locked['slot_id']]);
        $stmt = $pdo->prepare("UPDATE tour_slots SET booked_count = GREATEST(booked_count - ?, 0) WHERE id = ?");
        $stmt->execute([(int)$locked['people'], (int)$locked['slot_id']]);
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$booking['id']]);
        $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE booking_id = ? AND payment_status IN ('pending', 'processing')");
        $stmt->execute([$booking['id']]);
        $pdo->commit();
        throw new RuntimeException('The reservation expired before payment could be confirmed.');
    }

    $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'completed', paypal_capture_id = ?, paid_at = NOW(), updated_at = NOW() WHERE id = ? AND payment_status = 'processing'");
    $stmt->execute([$captureId, $booking['payment_id']]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Payment attempt was already processed.');

    $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ? AND status = 'pending'");
    $stmt->execute([$booking['id']]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Booking could not be confirmed.');

    $ticketNumber = 'TKT-' . strtoupper(bin2hex(random_bytes(6)));
    $stmt = $pdo->prepare("INSERT IGNORE INTO e_tickets (booking_id, ticket_number) VALUES (?, ?)");
    $stmt->execute([$booking['id'], $ticketNumber]);

    $pdo->commit();

    $stmt = $pdo->prepare("SELECT ticket_number FROM e_tickets WHERE booking_id = ? LIMIT 1");
    $stmt->execute([$booking['id']]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    $ticketNumber = $ticket['ticket_number'] ?? $ticketNumber;

    $ticketUrl = url('booking/generate-ticket.php?id=' . $booking['id']);
    $subject = 'Your Ocean & River Adventures E-Ticket';
    $message = "<html><body><h2>Your booking is confirmed!</h2><p>Hello " . e($booking['customer_name']) . ",</p><p><strong>Booking reference:</strong> " . e($booking['booking_reference']) . "</p><p><strong>Ticket number:</strong> " . e($ticketNumber) . "</p><p><strong>Activity:</strong> " . e($booking['tour_name']) . "</p><p><strong>Date:</strong> " . e($booking['tour_date']) . "</p><p><strong>People:</strong> " . e($booking['people']) . "</p><p><a href='" . e($ticketUrl) . "'>View your e-ticket</a></p></body></html>";
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: Ocean & River Adventures <bookings@example.com>\r\n";
    if (mail($booking['email'], $subject, $message, $headers)) {
        $stmt = $pdo->prepare("UPDATE e_tickets SET email_sent = 1, email_sent_at = NOW() WHERE booking_id = ?");
        $stmt->execute([$booking['id']]);
    }

    AppLogger::log('INFO', 'PayPal payment completed and booking confirmed.', [
        'booking_id' => $booking['id'],
        'payment_id' => $booking['payment_id']
    ]);
    $_SESSION['last_booking_id'] = (int)$booking['id'];
    redirect('booking/booking-success.php');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    AppLogger::log('ERROR', 'Payment verification or capture failed.', [
        'exception' => get_class($e),
        'reason' => $e->getMessage(),
        'booking_id' => $booking['id'] ?? null
    ]);
    http_response_code(400);
    exit('Payment could not be confirmed. Please contact support before trying to pay again.');
}
