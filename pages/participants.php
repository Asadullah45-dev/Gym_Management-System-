<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_table('contest_participation');
$base = '../'; $pageTitle = 'Contest Participants';
$q = trim($_GET['q'] ?? '');
$c = trim($_GET['c'] ?? '');
$list = []; $contests = []; $total = 0; $err = '';
$msg = $_GET['msg'] ?? '';
try {
    $contests = rows("SELECT c_id, c_name FROM " . tname('contest') . " ORDER BY c_id");
    $sql = "SELECT c_id, contest, contest_date, location, s_id, s_name, s_level, s_address, dob, s_phone, s_email, s_memtype, " .
           "s_height, s_weight, grade, rank_in_contest, c_winner, ROWIDTOCHAR(rid) AS ridstr FROM " . tname('v_contest_participants');
    $b = [];
    if ($c !== '') { $sql .= " WHERE c_id = :c"; $b[':c'] = $c; }
    $all = rows($sql . " ORDER BY c_id, rank_in_contest, s_name", $b);
    $total = count($all);
    $list = array_values(array_filter($all, function ($r) use ($q) { return row_matches($r, $q); }));
} catch (Exception $e) { $err = friendly_error($e->getMessage()); }
include __DIR__ . '/../includes/header.php';
?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<form class="toolbar" method="get">
    <select name="c" style="padding:8px">
        <option value="">All contests</option>
        <?php foreach ($contests as $k): ?>
            <option value="<?= h($k['C_ID']) ?>"<?= $c === (string)$k['C_ID'] ? ' selected' : '' ?>><?= h($k['C_ID'] . ' - ' . $k['C_NAME']) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="text" name="q" placeholder="Search in all columns..." value="<?= h($q) ?>">
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== '' || $c !== ''): ?><a class="btn gray" href="participants.php">Clear</a><?php endif; ?>
    <span class="spacer"></span>
    <?php if (can_write('contest_participation')): ?><a class="btn" href="add.php?t=contest_participation">+ Add participant</a><?php endif; ?>
</form>
<div class="table-wrap"><table>
    <tr><th>Contest</th><th>Date</th><th>Location</th><th>Student ID</th><th>Student</th><th>Level</th><th>Address</th>
        <th>Date of birth</th><th>Phone</th><th>Email</th><th>Membership</th><th>Height</th><th>Weight</th>
        <th>Grade</th><th>Rank</th><th>Winner</th><?php if (can_write('contest_participation')): ?><th>Actions</th><?php endif; ?></tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <td><?= h($r['CONTEST']) ?></td><td><?= h($r['CONTEST_DATE']) ?></td><td><?= h($r['LOCATION']) ?></td>
        <td><?= h($r['S_ID']) ?></td><td><?= h($r['S_NAME']) ?></td><td><?= h($r['S_LEVEL']) ?></td><td><?= h($r['S_ADDRESS']) ?></td>
        <td><?= h($r['DOB']) ?></td><td><?= h($r['S_PHONE']) ?></td><td><?= h($r['S_EMAIL']) ?></td><td><?= h($r['S_MEMTYPE']) ?></td>
        <td><?= h($r['S_HEIGHT']) ?></td><td><?= h($r['S_WEIGHT']) ?></td>
        <td><b><?= h($r['GRADE']) ?></b></td>
        <td><?= $r['GRADE'] === null ? '' : h($r['RANK_IN_CONTEST']) ?></td>
        <td><?= h($r['C_WINNER']) ?></td>
        <?php if (can_write('contest_participation')): ?>
        <td class="actions">
            <a class="btn small" href="edit.php?t=contest_participation&rid=<?= urlencode($r['RIDSTR']) ?>">Edit</a>
            <a class="btn small red" href="delete.php?t=contest_participation&rid=<?= urlencode($r['RIDSTR']) ?>">Delete</a>
        </td>
        <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="17" class="muted">No participants found.</td></tr><?php endif; ?>
</table></div>
<p class="muted">Showing <?= count($list) ?> of <?= $total ?> participants.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
