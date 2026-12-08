<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_table('monthly_fee');
$base = '../'; $pageTitle = 'Student Payments (Monthly)';
$q = trim($_GET['q'] ?? '');
$list = []; $total = 0; $err = '';
try {
    $all = rows("SELECT * FROM " . tname('v_student_payment_summary') . " ORDER BY s_id");
    $total = count($all);
    $list = array_values(array_filter($all, function ($r) use ($q) { return row_matches($r, $q); }));
} catch (Exception $e) { $err = friendly_error($e->getMessage()); }
include __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<form class="toolbar" method="get">
    <input type="text" name="q" placeholder="Search students..." value="<?= h($q) ?>">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn gray" href="payments.php">Clear</a><?php endif; ?>
    <span class="spacer"></span>
    <a class="btn gray" href="records.php?t=payment">Payment records</a>
    <a class="btn gray" href="records.php?t=monthly_fee">Monthly fees</a>
</form>
<div class="table-wrap"><table>
    <tr><th>ID</th><th>Student</th><th>Phone</th><th>Email</th><th>Membership</th><th>Registered</th>
        <th>Months</th><th>Paid months</th><th>Unpaid months</th><th>Total due</th><th>Total paid</th><th>Balance</th><th></th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <td><?= h($r['S_ID']) ?></td><td><?= h($r['S_NAME']) ?></td><td><?= h($r['S_PHONE']) ?></td><td><?= h($r['S_EMAIL']) ?></td>
        <td><?= h($r['MEMBERSHIP']) ?></td><td><?= h($r['REG_DATE']) ?></td>
        <td><?= h($r['MONTHS_TOTAL']) ?></td>
        <td><span class="badge paid"><?= h($r['MONTHS_PAID']) ?></span></td>
        <td><span class="badge unpaid"><?= h($r['MONTHS_UNPAID']) ?></span></td>
        <td><?= h($r['TOTAL_DUE']) ?></td><td><?= h($r['TOTAL_PAID']) ?></td><td><b><?= h($r['BALANCE']) ?></b></td>
        <td><a class="btn small" href="student_ledger.php?s=<?= urlencode($r['S_ID']) ?>">Fee history</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="13" class="muted">No records found.</td></tr><?php endif; ?>
</table></div>
<p class="muted">Showing <?= count($list) ?> of <?= $total ?> students.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
