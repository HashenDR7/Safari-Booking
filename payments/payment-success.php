<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../config/paypal.php';

require_login();

$user = current_user($pdo);
$orderId = trim($_GET['token'] ?? '');

if (!$user || $orderId === '') {
    AppLogger::log('WARNING', 'Invalid PayPal payment callback reference.', [
        'order_reference_present' => $orderId !== ''
    ]);
    exit('Invalid payment request.');
}

try {
    $stmt = $pdo->prepare("
        SELECT b.id, b.booking_reference, b.status,
               b.customer_name, b.email, b.people,
               s.tour_type, s.tour_date,
               p.id AS payment_id, p.amount, p.currency,
               p.payment_status, p.paypal_order_id
        FROM bookings b
        INNER JOIN tour_slots s ON s.id = b.slot_id
        INNER JOIN payments p ON p.booking_id = b.id
        WHERE p.paypal_order_id = ? AND b.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$orderId, $user['id']]);
    $booking = $stmt->fetch();

    if (!$booking) {
        AppLogger::log('WARNING', 'Payment verification failed: invalid PayPal order reference.', []);
        throw new Exception('Booking not found.');
    }

    if ($booking['payment_status'] === 'completed') {
        redirect('booking/booking-success.php');
    }

    if ($booking['status'] !== 'pending' ||
        $booking['payment_status'] !== 'pending') {
        throw new Exception('This booking is not awaiting payment.');
    }

    if ($booking['currency'] !== 'USD') {
        throw new Exception('Unexpected payment currency.');
    }

    // Capture the approved PayPal order on the server.
    $capture = paypal_request(
        'POST',
        '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture',
        null
    );

    if (($capture['status'] ?? '') !== 'COMPLETED') {
        throw new Exception('PayPal has not completed this payment.');
    }

    $purchase = $capture['purchase_units'][0] ?? [];
    $captureDetails = $purchase['payments']['captures'][0] ?? [];
    $capturedAmount = $captureDetails['amount'] ?? [];

    $expectedAmount = number_format((float)$booking['amount'], 2, '.', '');

    if (
        ($purchase['custom_id'] ?? '') !== (string)$booking['id'] ||
        ($capturedAmount['currency_code'] ?? '') !== 'USD' ||
        ($capturedAmount['value'] ?? '') !== $expectedAmount ||
        ($captureDetails['status'] ?? '') !== 'COMPLETED' ||
        empty($captureDetails['id'])
    ) {
        throw new Exception('PayPal payment details could not be verified.');
    }

    $captureId = $captureDetails['id'];

    $pdo->beginTransaction();

    // Lock the payment record to prevent duplicate ticket issuance.
    $stmt = $pdo->prepare("
        SELECT payment_status
        FROM payments
        WHERE id = ?
        FOR UPDATE
    ");
    $stmt->execute([$booking['payment_id']]);
    $payment = $stmt->fetch();

    if (!$payment || $payment['payment_status'] !== 'pending') {
        throw new Exception('Payment has already been processed.');
    }

    $stmt = $pdo->prepare("
        UPDATE payments
        SET payment_status = 'completed',
            paypal_capture_id = ?,
            paid_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$captureId, $booking['payment_id']]);

    $stmt = $pdo->prepare("
        UPDATE bookings
        SET status = 'confirmed'
        WHERE id = ? AND status = 'pending'
    ");
    $stmt->execute([$booking['id']]);

    if ($stmt->rowCount() !== 1) {
        throw new Exception('Could not confirm booking.');
    }

    $ticketNumber = 'TKT-' . strtoupper(bin2hex(random_bytes(6)));

    $stmt = $pdo->prepare("
        INSERT INTO e_tickets (booking_id, ticket_number)
        VALUES (?, ?)
    ");
    $stmt->execute([$booking['id'], $ticketNumber]);

    $pdo->commit();

    // Send the ticket link by email.
    $ticketUrl = url('booking/generate-ticket.php?id=' . $booking['id']);

    $subject = 'Your Ocean & River Adventures E-Ticket';

    $message = "
        <html>
        <body>
            <h2>Your booking is confirmed!</h2>
            <p>Hello " . e($booking['customer_name']) . ",</p>
            <p>Your PayPal payment has been successfully received.</p>
            <p><strong>Booking reference:</strong> " . e($booking['booking_reference']) . "</p>
            <p><strong>Ticket number:</strong> " . e($ticketNumber) . "</p>
            <p><strong>Activity:</strong> " . e(tour_name($booking['tour_type'])) . "</p>
            <p><strong>Date:</strong> " . e($booking['tour_date']) . "</p>
            <p><strong>People:</strong> " . e($booking['people']) . "</p>
            <p><a href='" . e($ticketUrl) . "'>View your e-ticket</a></p>
        </body>
        </html>
    ";

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Ocean & River Adventures <bookings@example.com>\r\n";

    $emailSent = mail($booking['email'], $subject, $message, $headers);

    if ($emailSent) {
        $stmt = $pdo->prepare("
            UPDATE e_tickets
            SET email_sent = 1, email_sent_at = NOW()
            WHERE booking_id = ?
        ");
        $stmt->execute([$booking['id']]);
    }

    AppLogger::log('INFO', 'Payment completed successfully.', [
        'booking_id' => $booking['id'],
        'payment_id' => $booking['payment_id']
    ]);

    $_SESSION['last_booking_id'] = (int)$booking['id'];

    redirect('booking/booking-success.php');

} catch (Throwable $e) {
    AppLogger::log('ERROR', 'Payment verification or capture failed.', [
        'exception' => get_class($e),
        'reason' => $e->getMessage(),
        'booking_id' => $booking['id'] ?? null
    ]);
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('PayPal capture: ' . $e->getMessage());

    http_response_code(400);
    exit('Payment could not be confirmed. Please contact support before trying to pay again.');
}
