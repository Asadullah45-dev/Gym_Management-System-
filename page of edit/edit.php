<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$t = $_GET['t'] ?? '';
require_table($t, true);
$def = $TABLES[$t];
$rid = $_GET['rid'] ?? '';
$base = '../'; $pageTitle = 'Edit - ' . $def['label'];
$errors = []; $vals = []; $err = '';

try {
    $row = rows("SELECT " . select_list($t) . " FROM " . tname($t) . " WHERE ROWID = CHARTOROWID(:rid)", [':rid' => $rid]);
    if (!$row) die('Record not found.');
    foreach (editable_cols($t, 'edit') as $c => $d) $vals[$c] = $row[0][strtoupper($c)] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_ok()) die('Invalid request.');
        [$errors, $vals] = validate($t, 'edit', $rid);
        if (!$errors) {
            update_row($t, $vals, $rid);
            header('Location: records.php?t=' . urlencode($t) . '&msg=' . urlencode('Record updated.')); exit;
        }
    }
} catch (Exception $e) { $err = friendly_error($e->getMessage()); }
include __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert error">Please fix the errors below.</div><?php endif; ?>
<form class="form" method="post">
    <?= csrf_field() ?>
    <?php render_form($t, $vals, $errors, 'edit'); ?>
    <div class="form-actions"><button class="btn" type="submit">Update</button>
    <a class="btn gray" href="records.php?t=<?= h($t) ?>">Cancel</a></div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
