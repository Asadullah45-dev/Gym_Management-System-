<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$t = $_GET['t'] ?? '';
require_table($t);
$def = $TABLES[$t];
$base = '../'; $pageTitle = $def['label'];

$q = trim($_GET['q'] ?? '');
$list = []; $total = 0; $err = ''; $map = [];
try {
    $all = rows("SELECT " . select_list($t) . " FROM " . tname($t) . " ORDER BY " . ($def['pk'] ?: 'ROWID'));
    // show readable names for foreign keys (student id -> "5 - Ali"), also searchable
    foreach ($def['cols'] as $c => $d) {
        if ($d['type'] !== 'fk') continue;
        try { $map[$c] = array_column(fk_options($d), 'L', 'V'); } catch (Exception $e) { continue; }
        foreach ($all as &$row) { $k = $row[strtoupper($c)] ?? null; $row['_FK_' . $c] = $map[$c][$k] ?? $k; }
        unset($row);
    }
    $total = count($all);
    // search in EVERY attribute of the table (empty search = all records)
    $list = array_values(array_filter($all, function ($r) use ($q) { return row_matches($r, $q); }));
} catch (Exception $e) { $err = friendly_error($e->getMessage()); }

$msg = $_GET['msg'] ?? '';
include __DIR__ . '/../includes/header.php';
?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>

<form class="toolbar" method="get">
    <input type="hidden" name="t" value="<?= h($t) ?>">
    <input type="text" name="q" placeholder="Search in all columns..." value="<?= h($q) ?>">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn gray" href="records.php?t=<?= h($t) ?>">Clear</a><?php endif; ?>
    <span class="spacer"></span>
    <?php if (can_write($t)): ?><a class="btn" href="add.php?t=<?= h($t) ?>">+ Add new</a><?php endif; ?>
</form>

<div class="table-wrap"><table>
    <tr>
        <?php foreach ($def['cols'] as $d): ?><th><?= h($d['label']) ?></th><?php endforeach; ?>
        <?php if ($t === 'contest'): ?><th>Participants</th><?php endif; ?>
        <?php if ($t === 'student' && can_read('monthly_fee')): ?><th>Fees</th><?php endif; ?>
        <?php if (can_write($t)): ?><th>Actions</th><?php endif; ?>
    </tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <?php foreach ($def['cols'] as $c => $d): ?><td><?= h($r['_FK_' . $c] ?? ($r[strtoupper($c)] ?? '')) ?></td><?php endforeach; ?>
        <?php if ($t === 'contest'): ?><td><a href="participants.php?c=<?= urlencode($r['C_ID']) ?>">View</a></td><?php endif; ?>
        <?php if ($t === 'student' && can_read('monthly_fee')): ?><td><a class="btn small gray" href="student_ledger.php?s=<?= urlencode($r['S_ID']) ?>">Fee history</a></td><?php endif; ?>
        <?php if (can_write($t)): ?>
        <td class="actions">
            <a class="btn small" href="edit.php?t=<?= h($t) ?>&rid=<?= urlencode($r['RID']) ?>">Edit</a>
            <a class="btn small red" href="delete.php?t=<?= h($t) ?>&rid=<?= urlencode($r['RID']) ?>">Delete</a>
        </td>
        <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="20" class="muted">No records found.</td></tr><?php endif; ?>
</table></div>
<p class="muted">Showing <?= count($list) ?> of <?= $total ?> records.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
