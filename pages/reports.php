<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$base = '../'; $pageTitle = 'Reports';

// ---------- report definitions ----------
$R = [
  'fees' => ['title' => 'Student Fees Report', 'need' => 'monthly_fee',
      'cols' => ['S_ID'=>'ID','S_NAME'=>'Student','S_PHONE'=>'Phone','MEMBERSHIP'=>'Membership','REG_DATE'=>'Registered',
                 'MONTHS_TOTAL'=>'Months','MONTHS_PAID'=>'Paid months','MONTHS_UNPAID'=>'Unpaid months',
                 'TOTAL_DUE'=>'Total fees','TOTAL_PAID'=>'Total paid','BALANCE'=>'Remaining'],
      'sum' => ['MONTHS_TOTAL','MONTHS_PAID','MONTHS_UNPAID','TOTAL_DUE','TOTAL_PAID','BALANCE']],
  'income' => ['title' => 'Monthly Income Report', 'need' => 'monthly_fee',
      'cols' => ['MONTH'=>'Month','STUDENTS'=>'Students','PAID_COUNT'=>'Paid','UNPAID_COUNT'=>'Unpaid',
                 'DUE'=>'Total fees','PAID'=>'Total paid','REMAINING'=>'Remaining'],
      'sum' => ['PAID_COUNT','UNPAID_COUNT','DUE','PAID','REMAINING']],
  'contests' => ['title' => 'Contest Results Report', 'need' => 'contest_participation',
      'cols' => ['CONTEST'=>'Contest','CONTEST_DATE'=>'Date','LOCATION'=>'Location','S_NAME'=>'Student',
                 'GRADE'=>'Grade','RNK'=>'Rank','C_WINNER'=>'Winner'],
      'sum' => []],
  'sales' => ['title' => 'Shop Sales Report', 'need' => 'sales_history',
      'cols' => ['ITEM'=>'Item','SALES_COUNT'=>'Number of sales','QTY'=>'Quantity sold','TOTAL'=>'Total money'],
      'sum' => ['SALES_COUNT','QTY','TOTAL']],
  'students' => ['title' => 'Students Report', 'need' => 'student',
      'cols' => ['S_ID'=>'ID','S_NAME'=>'Name','S_PHONE'=>'Phone','S_EMAIL'=>'Email','S_ADDRESS'=>'Address','S_MEMTYPE'=>'Membership type'],
      'sum' => []],
];
$avail = [];
foreach ($R as $k => $def) if (can_read($def['need'])) $avail[$k] = $def;

$key = $_GET['r'] ?? (array_key_first($avail) ?? '');
$f = $_GET['f'] ?? 'all';
$rowsOut = []; $err = '';

if (isset($avail[$key])) {
    $def = $avail[$key];
    try {
        switch ($key) {
            case 'fees':
                $w = ($f === 'unpaid') ? ' WHERE months_unpaid > 0' : '';
                $rowsOut = rows("SELECT * FROM " . tname('v_student_payment_summary') . $w . " ORDER BY s_id");
                break;
            case 'income':
                $rowsOut = rows("SELECT TO_CHAR(fee_month,'YYYY-MM') AS month, COUNT(*) AS students, " .
                    "SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) AS paid_count, " .
                    "SUM(CASE WHEN status='unpaid' THEN 1 ELSE 0 END) AS unpaid_count, " .
                    "SUM(amount_due) AS due, SUM(amount_paid) AS paid, SUM(GREATEST(amount_due - amount_paid, 0)) AS remaining " .
                    "FROM " . tname('v_monthly_ledger') . " GROUP BY TO_CHAR(fee_month,'YYYY-MM') ORDER BY 1");
                break;
            case 'contests':
                $rowsOut = rows("SELECT contest, contest_date, location, s_name, grade, " .
                    "CASE WHEN grade IS NULL THEN NULL ELSE rank_in_contest END AS rnk, c_winner FROM " .
                    tname('v_contest_participants') . " ORDER BY c_id, rank_in_contest, s_name");
                break;
            case 'sales':
                $rowsOut = rows("SELECT NVL(s.item_name,'(item removed)') AS item, COUNT(*) AS sales_count, " .
                    "SUM(h.item_quantity) AS qty, SUM(h.total_money) AS total FROM " . tname('sales_history') . " h LEFT JOIN " .
                    tname('shop') . " s ON s.item_id = h.item_id GROUP BY NVL(s.item_name,'(item removed)') ORDER BY total DESC");
                break;
            case 'students':
                $rowsOut = rows("SELECT s_id, s_name, s_phone, s_email, s_address, s_memtype FROM " . tname('student') . " ORDER BY s_id");
                break;
        }
    } catch (Exception $e) { $err = friendly_error($e->getMessage()); }

    // totals
    $totals = [];
    foreach ($def['sum'] as $c) { $totals[$c] = 0; foreach ($rowsOut as $r) $totals[$c] += (float)($r[$c] ?? 0); }

    // ---------- CSV download ----------
    if (($_GET['format'] ?? '') === 'csv' && !$err) {
        while (ob_get_level() > 0) @ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $key . '_report_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_values($def['cols']));
        foreach ($rowsOut as $r) {
            $line = [];
            foreach ($def['cols'] as $c => $lbl) $line[] = $r[$c] ?? '';
            fputcsv($out, $line);
        }
        if ($totals) {
            $line = []; $first = true;
            foreach ($def['cols'] as $c => $lbl) { $line[] = $first ? 'TOTAL' : ($totals[$c] ?? ''); $first = false; }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }
}
include __DIR__ . '/../includes/header.php';
?>
<?php if (!$avail): ?>
    <div class="alert error">Your user has no access to any report.</div>
<?php else: ?>
<div class="toolbar no-print">
    <?php foreach ($avail as $k => $d): ?>
        <a class="btn <?= $k === $key ? '' : 'gray' ?>" href="reports.php?r=<?= h($k) ?>"><?= h(str_replace(' Report', '', $d['title'])) ?></a>
    <?php endforeach; ?>
</div>

<?php if (isset($avail[$key])): $def = $avail[$key]; ?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<div class="box">
    <h2 style="margin-bottom:4px"><?= h($def['title']) ?></h2>
    <p class="muted" style="margin:0 0 14px">Generated on <?= date('Y-m-d H:i') ?> by <?= h(current_role()) ?> &middot; <?= count($rowsOut) ?> row(s)</p>

    <div class="toolbar no-print">
        <?php if ($key === 'fees'): ?>
            <a class="btn <?= $f === 'all' ? '' : 'gray' ?>" href="reports.php?r=fees&f=all">All students</a>
            <a class="btn <?= $f === 'unpaid' ? '' : 'gray' ?>" href="reports.php?r=fees&f=unpaid">Only students with unpaid months</a>
        <?php endif; ?>
        <span class="spacer"></span>
        <a class="btn green" href="reports.php?r=<?= h($key) ?>&f=<?= h($f) ?>&format=csv">Download CSV (Excel)</a>
        <button class="btn gray" type="button" onclick="window.print()">Print</button>
    </div>

    <div class="table-wrap"><table>
        <tr><?php foreach ($def['cols'] as $lbl): ?><th><?= h($lbl) ?></th><?php endforeach; ?></tr>
        <?php foreach ($rowsOut as $r): ?>
        <tr><?php foreach ($def['cols'] as $c => $lbl): ?><td><?= h($r[$c] ?? '') ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <?php if (!$rowsOut): ?><tr><td colspan="12" class="muted">No data for this report.</td></tr><?php endif; ?>
        <?php if ($rowsOut && $totals): ?>
        <tr class="total"><?php $first = true; foreach ($def['cols'] as $c => $lbl): ?>
            <td><?= $first ? 'TOTAL' : h(isset($totals[$c]) ? $totals[$c] : '') ?></td><?php $first = false; endforeach; ?></tr>
        <?php endif; ?>
    </table></div>
</div>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
