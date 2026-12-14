<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/services/customer-cancellation.php';
if ($method !== 'POST') {
    abort(405, 'روش غیرمجاز');
}
$u = requireUser();
checkCsrf();
rateLimit('cancel-customer', 30, 600, (string)$u['id']);
cancelCustomerBooking((int)($_POST['booking_id'] ?? 0), (int)$u['id']);
flash('ok', 'نوبت لغو شد.');
redirect(route('dashboard'));
