<?php
/**
 * Vadiva Creative Labs - Razorpay Webhook Endpoint
 * Asynchronously captures and verifies payment events from Razorpay,
 * updating local backup and Google Sheets even if the user closes their browser
 * during mobile UPI checkout.
 */

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/event-config.php';

$webhookSecret = getenv('RAZORPAY_WEBHOOK_SECRET') ?: EVENT_RAZORPAY_KEY_SECRET;
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

if (empty($payload) || empty($signature)) {
    http_response_code(400);
    echo json_encode(array('status' => 'error', 'message' => 'Missing payload or signature'));
    exit;
}

$expectedSignature = hash_hmac('sha256', $payload, $webhookSecret);
if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(400);
    echo json_encode(array('status' => 'error', 'message' => 'Invalid webhook signature'));
    exit;
}

/**
 * Helper: POST JSON to Google Apps Script Web App with redirect support
 */
function postToEventGas($gasPayload) {
    if (!EVENT_GAS_URL || strpos(EVENT_GAS_URL, 'AKfy') === false) {
        return null;
    }
    $ch = curl_init(EVENT_GAS_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($gasPayload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $resp = @curl_exec($ch);
    @curl_close($ch);
    if ($resp) {
        return json_decode($resp, true);
    }
    return null;
}

$data = json_decode($payload, true);
$event = $data['event'] ?? '';

if ($event === 'payment.captured' || $event === 'order.paid') {
    $paymentEntity = $data['payload']['payment']['entity'] ?? array();
    $orderEntity = $data['payload']['order']['entity'] ?? array();

    $paymentId = $paymentEntity['id'] ?? '';
    $orderId = $paymentEntity['order_id'] ?? ($orderEntity['id'] ?? '');

    $orderNotes = is_array($orderEntity['notes'] ?? null) ? $orderEntity['notes'] : array();
    $paymentNotes = is_array($paymentEntity['notes'] ?? null) ? $paymentEntity['notes'] : array();
    $notes = array_merge($orderNotes, $paymentNotes);

    $uid = trim($notes['participantUID'] ?? '');
    $eventName = trim($notes['eventName'] ?? '');
    $eventInfo = getEventInfo($eventName ?: ($paymentEntity['description'] ?? ''));

    // Only process payments belonging to our 2026 event registration system
    if (empty($uid) || !$eventInfo) {
        http_response_code(200);
        echo json_encode(array('status' => 'ignored', 'reason' => 'Not a 2026 event registration payment'));
        exit;
    }

    // 1. Update local persistent backup
    $backupFile = __DIR__ . '/event_registrations_backup.json';
    if (file_exists($backupFile)) {
        $backupList = json_decode(@file_get_contents($backupFile), true) ?: array();
        $foundLocal = false;
        foreach ($backupList as $idx => $item) {
            if ((!empty($uid) && ($item['participantUID'] ?? '') === $uid) || (!empty($orderId) && ($item['razorpayOrderId'] ?? '') === $orderId)) {
                $backupList[$idx]['paymentStatus'] = 'Paid';
                $backupList[$idx]['registrationStatus'] = 'Confirmed';
                $backupList[$idx]['razorpayPaymentId'] = $paymentId;
                $backupList[$idx]['paidAt'] = date('Y-m-d H:i:s');
                $foundLocal = true;
                break;
            }
        }
        if (!$foundLocal) {
            $backupList[] = array(
                'participantUID' => $uid,
                'eventName' => $eventInfo['title'],
                'eventSlug' => $eventInfo['id'],
                'parentName' => trim($notes['parentName'] ?? ''),
                'studentName' => trim($notes['studentName'] ?? ''),
                'studentClass' => trim($notes['studentClass'] ?? ''),
                'schoolName' => trim($notes['schoolName'] ?? ''),
                'email' => trim($notes['email'] ?? ($paymentEntity['email'] ?? '')),
                'city' => trim($notes['city'] ?? ''),
                'location' => trim($notes['location'] ?? ''),
                'amountINR' => $eventInfo['feeINR'],
                'razorpayOrderId' => $orderId,
                'razorpayPaymentId' => $paymentId,
                'registrationStatus' => 'Confirmed',
                'paymentStatus' => 'Paid',
                'createdAt' => date('Y-m-d H:i:s'),
                'paidAt' => date('Y-m-d H:i:s')
            );
        }
        @file_put_contents($backupFile, json_encode($backupList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    // 2. Confirm existing Pending row in Google Sheet via GAS (with redirect support)
    $confirmResp = postToEventGas(array(
        'action' => 'confirmPayment',
        'participantUID' => $uid,
        'razorpayOrderId' => $orderId,
        'razorpayPaymentId' => $paymentId,
        'eventName' => $eventInfo['title']
    ));

    // 3. Fallback: If the provisional row was never written during create-order, register it now as Confirmed/Paid
    if (!$confirmResp || empty($confirmResp['record'])) {
        postToEventGas(array(
            'action' => 'register',
            'participantUID' => $uid,
            'eventName' => $eventInfo['title'],
            'parentName' => trim($notes['parentName'] ?? ''),
            'studentName' => trim($notes['studentName'] ?? ''),
            'studentClass' => trim($notes['studentClass'] ?? ''),
            'schoolName' => trim($notes['schoolName'] ?? ''),
            'email' => trim($notes['email'] ?? ($paymentEntity['email'] ?? '')),
            'city' => trim($notes['city'] ?? ''),
            'location' => trim($notes['location'] ?? ''),
            'registrationStatus' => 'Confirmed',
            'paymentStatus' => 'Paid',
            'razorpayOrderId' => $orderId,
            'razorpayPaymentId' => $paymentId
        ));
    }
}

http_response_code(200);
echo json_encode(array('status' => 'success'));
