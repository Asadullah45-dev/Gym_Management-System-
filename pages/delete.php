<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$t = $_GET['t'] ?? '';
require_table($t, true);
$def = $TABLES[$t];
$rid = $_GET['rid'] ?? '';
$base = '../'; $pageTitle = 'Delete - ' . $def['label'];
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) die('Invalid request.');
    try {
        run("DELETE FROM " . tname($t) . " WHERE ROWID = CHARTOROWID(:rid)", [':rid' => $rid], true);
        header('Location: records.php?t=' . urlencode($t) . '&msg=' . urlencode('Record deleted.')); exit;
    } catch (Exception $e) { $err = friendly_error($e->getMessage()); }
}
$row = [];
try { $row = rows("SELECT " . select_list($t) . " FROM " . tname($t) . " WHERE ROWID = CHARTOROWID(:rid)", [':rid' => $rid]); }
catch (Exception $e) { $err = friendly_error($e->getMessage()); }
include __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<?php if ($row): ?>
<div class="form">
    <p>Are you sure you want to delete this record?</p>
    <?php foreach ($def['cols'] as $c => $d): ?>
        <p><b><?= h($d['label']) ?>:</b> <?= h($row[0][strtoupper($c)]) ?></p>
    <?php endforeach; ?>
    <?php if ($t === 'student'): ?><p class="alert error">Deleting a student also deletes their payments (ON DELETE CASCADE).</p><?php endif; ?>
    <?php if ($t === 'membership'): ?><p class="alert error">Deleting a membership also deletes its students (ON DELETE CASCADE).</p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-actions"><button class="btn red" type="submit">Yes, delete</button>
        <a class="btn gray" href="records.php?t=<?= h($t) ?>">Cancel</a></div>
    </form>
</div>
<?php else: ?><p>Record not found.</p><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
