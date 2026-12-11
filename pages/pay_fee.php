<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_table('payment', true);
$sid = $_POST['s'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) die('Invalid request.');
$url = 'student_ledger.php?s=' . urlencode($sid);
try {
    run("BEGIN " . tname('sp_pay_fee') . "(:f); END;", [':f' => $_POST['fee_id'] ?? ''], true);
    header('Location: ' . $url . '&msg=' . urlencode('Month paid.'));
} catch (Exception $e) {
    header('Location: ' . $url . '&err=' . urlencode(friendly_error($e->getMessage())));
}
