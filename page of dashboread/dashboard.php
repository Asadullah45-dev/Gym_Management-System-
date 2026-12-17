<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$base = '../'; $pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';

$counts = []; $extra = []; $upcoming = []; $err = '';
try {
    foreach ($TABLES as $t => $def)
        if (can_read($t)) $counts[$t] = scalar("SELECT COUNT(*) FROM " . tname($t));
    if (can_read('payment'))       $extra['Total payments'] = number_format((float)scalar("SELECT NVL(SUM(p_amount),0) FROM " . tname('payment')));
    if (can_read('sales_history')) $extra['Total shop sales'] = number_format((float)scalar("SELECT NVL(SUM(total_money),0) FROM " . tname('sales_history')));
    if (can_read('equipment'))     $extra['Equipment needing attention'] = scalar("SELECT COUNT(*) FROM " . tname('equipment') . " WHERE e_status IN ('under_repair','damaged')");
    if (can_read('contest'))
        $upcoming = rows("SELECT c_name, c_type, TO_CHAR(c_date,'YYYY-MM-DD') AS c_date, c_location FROM " . tname('contest') .
                         " WHERE c_date >= TRUNC(SYSDATE) ORDER BY c_date FETCH FIRST 5 ROWS ONLY");
} catch (Exception $e) { $err = friendly_error($e->getMessage()); }
?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>

<div class="cards">
<?php foreach ($counts as $t => $n): ?>
    <a class="card" href="records.php?t=<?= $t ?>"><div class="ico"><?= table_icon($t) ?></div><div class="num"><?= h($n) ?></div><div class="lbl"><?= h($TABLES[$t]['label']) ?></div></a>
<?php endforeach; ?>
</div>

<?php if ($extra): ?>
<div class="cards">
<?php foreach ($extra as $label => $val): ?>
    <div class="card"><div class="ico">📊</div><div class="num"><?= h($val) ?></div><div class="lbl"><?= h($label) ?></div></div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (can_read('contest')): ?>
<div class="box">
    <h2>Upcoming contests</h2>
    <?php if (!$upcoming): ?><p class="muted">No upcoming contests.</p><?php else: ?>
    <div class="table-wrap"><table>
        <tr><th>Name</th><th>Type</th><th>Date</th><th>Location</th></tr>
        <?php foreach ($upcoming as $r): ?>
        <tr><td><?= h($r['C_NAME']) ?></td><td><?= h($r['C_TYPE']) ?></td><td><?= h($r['C_DATE']) ?></td><td><?= h($r['C_LOCATION']) ?></td></tr>
        <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
