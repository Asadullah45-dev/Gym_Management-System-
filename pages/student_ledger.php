<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_table('monthly_fee');
$sid = $_GET['s'] ?? '';
$filter = $_GET['status'] ?? 'all';           // all | paid | unpaid
$base = '../'; $pageTitle = 'Student Fee History';
$err = $_GET['err'] ?? ''; $msg = $_GET['msg'] ?? '';
$stu = null; $months = []; $pays = [];
try {
    $r = rows("SELECT s.s_id, s.s_name, s.s_level, s.s_address, TO_CHAR(s.s_dob,'YYYY-MM-DD') AS s_dob, s.s_phone, s.s_email, " .
              "s.s_memtype, s.s_height, s.s_weight, TO_CHAR(s.s_regdate,'YYYY-MM-DD') AS s_regdate, " .
              "m.m_name, m.m_duration, m.m_price FROM " . tname('student') . " s JOIN " . tname('membership') .
              " m ON m.m_id = s.m_id WHERE s.s_id = :s", [':s' => $sid]);
    $stu = $r[0] ?? null;
    if ($stu) {
        $months = rows("SELECT fee_id, TO_CHAR(fee_month,'Mon YYYY') AS MONTH_NAME, amount_due, amount_paid, status, " .
                       "TO_CHAR(last_payment,'YYYY-MM-DD') AS LAST_PAY FROM " . tname('v_monthly_ledger') .
                       " WHERE s_id = :s ORDER BY fee_month", [':s' => $sid]);
        $pays = rows("SELECT p.p_id, TO_CHAR(p.p_date,'YYYY-MM-DD') AS P_DATE, p.p_amount, TO_CHAR(f.fee_month,'Mon YYYY') AS FOR_MONTH " .
                     "FROM " . tname('payment') . " p LEFT JOIN " . tname('monthly_fee') . " f ON f.fee_id = p.fee_id " .
                     "WHERE p.s_id = :s ORDER BY p.p_date, p.p_id", [':s' => $sid]);
    }
} catch (Exception $e) { $err = friendly_error($e->getMessage()); }

$due = $paid = $np = $nu = 0;
foreach ($months as $m) {
    $due += $m['AMOUNT_DUE']; $paid += $m['AMOUNT_PAID'];
    if ($m['STATUS'] === 'paid') $np++; else $nu++;
}
$remaining = 0;
foreach ($months as $m) $remaining += max($m['AMOUNT_DUE'] - $m['AMOUNT_PAID'], 0);
$shown = array_values(array_filter($months, function ($m) use ($filter) { return $filter === 'all' || $m['STATUS'] === $filter; }));
include __DIR__ . '/../includes/header.php';
?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<p><a href="payments.php">&larr; Back to all students</a></p>

<?php if (!$stu): ?><p>Student not found.</p><?php else: ?>
<div class="box">
    <h2><?= h($stu['S_NAME']) ?> <span class="muted">(Student ID <?= h($stu['S_ID']) ?>)</span></h2>
    <div class="info">
        <div><span>Registration date</span><?= h($stu['S_REGDATE']) ?></div>
        <div><span>Membership</span><?= h($stu['M_NAME']) ?></div>
        <div><span>Membership duration / price</span><?= h($stu['M_DURATION']) ?> month(s) / <?= h($stu['M_PRICE']) ?></div>
        <div><span>Fee per month</span><?= $months ? h($months[0]['AMOUNT_DUE']) : '-' ?></div>
        <div><span>Membership type</span><?= h($stu['S_MEMTYPE']) ?></div>
        <div><span>Level</span><?= h($stu['S_LEVEL']) ?></div>
        <div><span>Phone</span><?= h($stu['S_PHONE']) ?></div>
        <div><span>Email</span><?= h($stu['S_EMAIL']) ?></div>
        <div><span>Address</span><?= h($stu['S_ADDRESS']) ?></div>
        <div><span>Date of birth</span><?= h($stu['S_DOB']) ?></div>
        <div><span>Height</span><?= h($stu['S_HEIGHT']) ?></div>
        <div><span>Weight</span><?= h($stu['S_WEIGHT']) ?></div>
    </div>
</div>

<div class="cards">
    <div class="card"><div class="ico">🗓️</div><div class="num"><?= count($months) ?></div><div class="lbl">Months since registration</div></div>
    <div class="card"><div class="ico">✅</div><div class="num"><?= $np ?></div><div class="lbl">Paid months</div></div>
    <div class="card"><div class="ico">⏳</div><div class="num"><?= $nu ?></div><div class="lbl">Unpaid months</div></div>
    <div class="card"><div class="ico">🧾</div><div class="num"><?= h($due) ?></div><div class="lbl">Total fees (all months)</div></div>
    <div class="card"><div class="ico">💵</div><div class="num"><?= h($paid) ?></div><div class="lbl">Total paid</div></div>
    <div class="card"><div class="ico">⚠️</div><div class="num"><?= h($remaining) ?></div><div class="lbl">Still to pay</div></div>
</div>

<?php
// one box per month, unpaid months and paid months in separate groups
$groups = ['unpaid' => 'Unpaid months', 'paid' => 'Paid months'];
foreach ($groups as $st => $title):
    $list = array_values(array_filter($months, function ($m) use ($st) { return $m['STATUS'] === $st; }));
?>
<h2 class="group-title <?= $st ?>"><?= $title ?> (<?= count($list) ?>)</h2>
<?php if (!$list): ?>
    <p class="muted"><?= $st === 'unpaid' ? 'No unpaid months - everything is paid.' : 'No paid months yet.' ?></p>
<?php else: ?>
<div class="months">
    <?php foreach ($list as $m): ?>
    <div class="month <?= h($m['STATUS']) ?>">
        <h3><?= h($m['MONTH_NAME']) ?> <span class="badge <?= h($m['STATUS']) ?>"><?= h(strtoupper($m['STATUS'])) ?></span></h3>
        <div class="row"><span>Fee</span><b><?= h($m['AMOUNT_DUE']) ?></b></div>
        <div class="row"><span>Paid</span><b><?= h($m['AMOUNT_PAID']) ?></b></div>
        <div class="row"><span>Remaining</span><b><?= h(max($m['AMOUNT_DUE'] - $m['AMOUNT_PAID'], 0)) ?></b></div>
        <div class="row"><span>Last payment</span><b><?= h($m['LAST_PAY'] ?: '-') ?></b></div>
        <?php if ($st === 'unpaid' && can_write('payment')): ?>
        <form method="post" action="pay_fee.php">
            <?= csrf_field() ?>
            <input type="hidden" name="fee_id" value="<?= h($m['FEE_ID']) ?>">
            <input type="hidden" name="s" value="<?= h($sid) ?>">
            <button class="btn green small" type="submit">Pay this month</button>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endforeach; ?>
<?php if (!$months): ?><p class="muted">This student has no monthly fees yet. Run gym_plsql.sql (it creates the monthly fees).</p><?php endif; ?>

<div class="box" style="margin-top:24px">
    <h2>Every payment this student made</h2>
    <div class="table-wrap"><table>
        <tr><th>#</th><th>Payment ID</th><th>Payment date</th><th>Amount</th><th>For month</th></tr>
        <?php $n = 0; foreach ($pays as $o): $n++; ?>
        <tr><td><?= $n ?></td><td><?= h($o['P_ID']) ?></td><td><?= h($o['P_DATE']) ?></td><td><?= h($o['P_AMOUNT']) ?></td><td><?= h($o['FOR_MONTH'] ?: 'not linked to a month') ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$pays): ?><tr><td colspan="5" class="muted">No payments yet.</td></tr><?php endif; ?>
    </table></div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
