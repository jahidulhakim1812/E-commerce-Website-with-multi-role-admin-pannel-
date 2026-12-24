<?php
require_once 'includes/core.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);
csrf_check();

$orderNo = trim((string)($_POST['order_no'] ?? ''));
if (!preg_match('/^DN[0-9]{6}[A-F0-9]{5}$/', $orderNo)) json_out(['ok' => false], 400);

$access = $_SESSION['order_notification_access'][$orderNo] ?? 0;
if (!$access || (int)$access < time() - 3600) json_out(['ok' => false], 403);

$orderId = (int)val('SELECT id FROM orders WHERE order_no=?', [$orderNo]);
if (!$orderId) json_out(['ok' => false], 404);

ensure_order_notification_jobs();
$claimed = q(
    "UPDATE order_notification_jobs
     SET status='processing', last_error=NULL, updated_at=NOW()
     WHERE order_id=? AND (status='pending' OR (status='processing' AND updated_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)))",
    [$orderId]
)->rowCount();

if (!$claimed) {
    $jobStatus = val('SELECT status FROM order_notification_jobs WHERE order_id=?', [$orderId]);
    if ($jobStatus === 'failed') {
        json_out(['ok' => false, 'message' => 'One or more order confirmations could not be sent.'], 502);
    }
    json_out(['ok' => true, 'status' => 'already_processed']);
}

session_write_close();

try {
    $staffSent = false;
    $customerSent = notify_order($orderId, $staffSent);
    $smsSent = send_order_sms($orderId);
    $order = row('SELECT email,status FROM orders WHERE id=?', [$orderId]);
    $failures = [];
    if (S('mail_enabled') === '1') {
        if ($order['email'] && filter_var($order['email'], FILTER_VALIDATE_EMAIL) && !$customerSent) $failures[] = 'Customer email failed';
        if ($order['status'] === 'pending' && !$staffSent) $failures[] = 'Staff email failed';
    }
    if (S('sms_enabled') === '1' && !$smsSent) $failures[] = 'Order SMS failed';
    if ($failures) throw new RuntimeException(implode('; ', $failures));
    q("UPDATE order_notification_jobs SET status='done', last_error=NULL WHERE order_id=?", [$orderId]);
    json_out(['ok' => true]);
} catch (Throwable $error) {
    error_log('Order notification job failed for order ' . $orderNo . ': ' . $error->getMessage());
    q(
        "UPDATE order_notification_jobs SET status='failed', last_error=? WHERE order_id=?",
        [mb_substr($error->getMessage(), 0, 255), $orderId]
    );
    json_out(['ok' => false, 'message' => 'The order was placed, but one or more confirmations could not be sent. Please contact the store.'], 502);
}
