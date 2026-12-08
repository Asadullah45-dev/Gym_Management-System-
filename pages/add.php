<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$t = $_GET['t'] ?? '';
require_table($t, true);
$def = $TABLES[$t];
$base = '../'; $pageTitle = 'Add - ' . $def['label'];
$errors = []; $vals = []; $err = '';

// defaults
foreach (editable_cols($t, 'add') as $c => $d) {
    if (!empty($d['default_today'])) $vals[$c] = date('Y-m-d');
    if (isset($d['default'])) $vals[$c] = $d['default'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) die('Invalid request.');
    try {
        [$errors, $vals] = validate($t, 'add');
        if (!$errors) {
            insert_row($t, $vals);
            header('Location: records.php?t=' . urlencode($t) . '&msg=' . urlencode('Record added.')); exit;
        }
    } catch (Exception $e) { $err = friendly_error($e->getMessage()); }
}
include __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert error">Please fix the errors below.</div><?php endif; ?>
<form class="form" method="post">
    <?= csrf_field() ?>
    <?php if ($def['pk'] && $def['identity']): ?><p class="muted">The ID is generated automatically.</p><?php endif; ?>
    <?php if ($t === 'sales_history'): ?><p class="muted">Total is calculated automatically (quantity x unit price).</p><?php endif; ?>
    <?php render_form($t, $vals, $errors, 'add'); ?>
    <div class="form-actions"><button class="btn" type="submit">Save</button>
    <a class="btn gray" href="records.php?t=<?= h($t) ?>">Cancel</a></div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
