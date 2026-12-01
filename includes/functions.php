<?php
session_start();
ob_start();
register_shutdown_function('finish_request');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/tables.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// ---------- auth / permissions ----------
function require_login() {
    if (empty($_SESSION['user'])) { header('Location: ../auth/login.php'); exit; }
    prune_tables();
}
// remove tables / columns from the definitions that do not exist in the database,
// so the pages keep working even if gym_plsql.sql has not been run yet
function prune_tables() {
    global $TABLES;
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $owner = strtoupper(DB_SCHEMA ?: $_SESSION['user']);
        $r = rows("SELECT table_name AS T, column_name AS C FROM all_tab_columns WHERE owner = :o", [':o' => $owner]);
    } catch (Exception $e) { return; }
    if (!$r) return;
    $have = [];
    foreach ($r as $x) $have[strtolower($x['T'])][strtolower($x['C'])] = true;
    foreach ($TABLES as $t => $def) {
        if (!isset($have[$t])) { unset($TABLES[$t]); continue; }
        foreach ($def['cols'] as $c => $d)
            if (!isset($have[$t][$c])) unset($TABLES[$t]['cols'][$c]);
    }
}
function current_role() { return $_SESSION['user'] ?? ''; }
function can_read($t)  { global $PERMISSIONS, $TABLES; return isset($TABLES[$t]) && isset($PERMISSIONS[current_role()][$t]); }
function can_write($t) { global $PERMISSIONS; return ($PERMISSIONS[current_role()][$t] ?? '') === 'write'; }
function require_table($t, $write = false) {
    global $TABLES;
    if (!isset($TABLES[$t]) || !can_read($t) || ($write && !can_write($t))) {
        http_response_code(403);
        die('<p style="font-family:sans-serif;padding:30px">Access denied for user <b>' . h(current_role()) . '</b>.</p>');
    }
}
function conn() {
    if (empty($GLOBALS['_db'])) $GLOBALS['_db'] = db_connect($_SESSION['user'], $_SESSION['pass']);
    return $GLOBALS['_db'];
}
// send the full page to the browser FIRST, then close Oracle ourselves
// (avoids the page being cut off if the OCI8 driver crashes while closing)
function finish_request() {
    while (ob_get_level() > 0) @ob_end_flush();
    @flush();
    if (!empty($GLOBALS['_db'])) { @oci_close($GLOBALS['_db']); $GLOBALS['_db'] = null; }
}

// ---------- CSRF ----------
function csrf_field() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}
function csrf_ok() { return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }

// ---------- database helpers ----------
function tname($t) { return (DB_SCHEMA ? DB_SCHEMA . '.' : '') . $t; }

function run($sql, $binds = [], $commit = false) {
    $st = oci_parse(conn(), $sql);
    foreach ($binds as $k => &$v) oci_bind_by_name($st, $k, $v);
    unset($v);
    if (!@oci_execute($st, $commit ? OCI_COMMIT_ON_SUCCESS : OCI_NO_AUTO_COMMIT)) {
        $e = oci_error($st);
        throw new Exception($e['message']);
    }
    return $st;
}
function rows($sql, $binds = []) {
    $st = run($sql, $binds);
    $r = [];
    while ($row = oci_fetch_assoc($st)) $r[] = $row;
    @oci_free_statement($st);
    return $r;
}
function scalar($sql, $binds = []) {
    $r = rows($sql, $binds);
    return $r ? array_values($r[0])[0] : null;
}
function friendly_error($msg) {
    $f = friendly_error_base($msg);
    if ($f !== $msg && strpos($msg, 'ORA-20') === false) $f .= ' [' . trim(strtok($msg, "\n")) . ']';
    return $f;
}
function friendly_error_base($msg) {
    if (strpos($msg, 'UQ_FEE_MONTH') !== false) return 'This student already has a fee for that month. Choose another month.';
    if (strpos($msg, 'UQ_PART_CONTEST_STUDENT') !== false) return 'This student is already registered in this contest.';
    if (preg_match('/ORA-20\d{3}: ([^\n]*)/', $msg, $m)) return $m[1];   // messages from triggers / procedures
    if (strpos($msg, 'ORA-00001') !== false) return 'Duplicate value: a UNIQUE / PRIMARY KEY constraint was violated.';
    if (strpos($msg, 'ORA-02291') !== false) return 'The selected parent record does not exist (foreign key).';
    if (strpos($msg, 'ORA-02292') !== false) return 'Cannot delete: other records still depend on this one (foreign key).';
    if (strpos($msg, 'ORA-02290') !== false) return 'A CHECK constraint was violated. Please check the values.';
    if (strpos($msg, 'ORA-01400') !== false) return 'A required (NOT NULL) value is missing.';
    if (strpos($msg, 'ORA-01031') !== false || strpos($msg, 'ORA-00942') !== false) return 'You do not have permission for this action.';
    if (strpos($msg, 'ORA-12899') !== false) return 'A value is too long for its column.';
    return $msg;
}

// ---------- column helpers ----------
function select_list($t) {
    global $TABLES;
    $parts = ['ROWIDTOCHAR(ROWID) AS RID'];
    foreach ($TABLES[$t]['cols'] as $c => $d)
        $parts[] = $d['type'] === 'date' ? "TO_CHAR($c,'YYYY-MM-DD') AS $c" : $c;
    return implode(', ', $parts);
}
function fk_options($d) {
    $fk = $d['fk'];
    $w = isset($fk['where']) ? ' WHERE ' . $fk['where'] : '';
    return rows("SELECT {$fk['key']} AS V, {$fk['label']} AS L FROM " . tname($fk['table']) . "$w ORDER BY {$fk['key']}");
}
// what the user typed (id, full "5 - Ali", or part of the name) -> the real id; null if not exactly one match
function resolve_fk($d, $text) {
    $text = trim($text);
    $opts = fk_options($d);
    if ($text !== '' && ctype_digit($text)) {
        foreach ($opts as $o) if ((string)$o['V'] === $text) return $o['V'];
    }
    foreach ($opts as $o) if (strcasecmp($o['L'], $text) === 0) return $o['V'];
    $hits = [];
    foreach ($opts as $o) if ($text !== '' && mb_stripos($o['L'], $text) !== false) $hits[] = $o['V'];
    return count($hits) === 1 ? $hits[0] : null;
}
function resolve_option($options, $text) {
    foreach ($options as $o) if (strcasecmp($o, $text) === 0) return $o;
    $hits = [];
    foreach ($options as $o) if ($text !== '' && stripos($o, $text) !== false) $hits[] = $o;
    return count($hits) === 1 ? $hits[0] : null;
}
function editable_cols($t, $mode) {
    global $TABLES;
    $out = [];
    foreach ($TABLES[$t]['cols'] as $c => $d) {
        if (!empty($d['virtual']) || !empty($d['formhide'])) continue;         // generated / trigger-filled column
        if (!empty($d['pk']) && $TABLES[$t]['identity']) continue;             // identity PK is auto-generated
        if (!empty($d['pk']) && $mode === 'edit') continue;                    // PK is not edited
        $out[$c] = $d;
    }
    return $out;
}

// ---------- validation (mirrors the Oracle constraints) ----------
function validate($t, $mode, $rid = null) {
    $errors = []; $vals = [];
    foreach (editable_cols($t, $mode) as $c => $d) {
        $v = trim($_POST[$c] ?? '');
        $label = $d['label'];
        $vals[$c] = $v;
        if ($v === '') {
            if (!empty($d['req'])) $errors[$c] = "$label is required.";
            continue;
        }
        switch ($d['type']) {
            case 'text': case 'email':
                if (isset($d['max']) && mb_strlen($v) > $d['max']) $errors[$c] = "$label must be at most {$d['max']} characters.";
                if ($d['type'] === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[$c] = "$label is not a valid email.";
                break;
            case 'number':
                if (!is_numeric($v)) { $errors[$c] = "$label must be a number."; break; }
                if (!empty($d['int']) && !preg_match('/^-?\d+$/', $v)) { $errors[$c] = "$label must be a whole number."; break; }
                if (isset($d['min']) && $v < $d['min']) { $errors[$c] = "$label must be at least {$d['min']}."; break; }
                if (isset($d['lte']) && $v > $d['lte']) { $errors[$c] = "$label must be at most {$d['lte']}."; break; }
                if (isset($d['gt'])  && $v <= $d['gt']) { $errors[$c] = "$label must be greater than {$d['gt']}."; break; }
                if (isset($d['digits']) && strlen(ltrim($v, '-')) > $d['digits']) { $errors[$c] = "$label can have at most {$d['digits']} digits."; break; }
                if (isset($d['maxint']) && strlen(explode('.', ltrim($v, '-'))[0]) > $d['maxint']) { $errors[$c] = "$label is too large."; break; }
                if (isset($d['decimals']) && preg_match('/\.\d{' . ($d['decimals'] + 1) . ',}/', $v)) { $errors[$c] = "$label allows at most {$d['decimals']} decimals."; break; }
                break;
            case 'date':
                $dt = DateTime::createFromFormat('Y-m-d', $v);
                if (!$dt || $dt->format('Y-m-d') !== $v) $errors[$c] = "$label is not a valid date.";
                break;
            case 'select':
                $hit = resolve_option($d['options'], $v);
                if ($hit === null) $errors[$c] = "$label must be one of: " . implode(', ', $d['options']) . '.';
                else $vals[$c] = $hit;
                break;
            case 'fk':
                $id = resolve_fk($d, $v);
                if ($id === null) $errors[$c] = "Type a few letters of the $label and pick one name from the suggestions.";
                else $vals[$c] = $id;
                break;
        }
        // UNIQUE constraints
        if (!isset($errors[$c]) && !empty($d['unique'])) {
            $sql = "SELECT COUNT(*) FROM " . tname($t) . " WHERE $c = :v";
            $b = [':v' => $v];
            if ($rid) { $sql .= " AND ROWID <> CHARTOROWID(:rid)"; $b[':rid'] = $rid; }
            if (scalar($sql, $b)) $errors[$c] = "$label already exists (must be unique).";
        }
    }
    // one fee row per student per month (the date is always moved to the 1st of its month)
    if ($t === 'monthly_fee' && empty($errors['fee_month']) && empty($errors['s_id']) && !empty($vals['fee_month']) && !empty($vals['s_id'])) {
        $sql = "SELECT COUNT(*) FROM " . tname('monthly_fee') . " WHERE s_id = :s AND fee_month = TRUNC(TO_DATE(:d,'YYYY-MM-DD'),'MM')";
        $b = [':s' => $vals['s_id'], ':d' => $vals['fee_month']];
        if ($rid) { $sql .= " AND ROWID <> CHARTOROWID(:rid)"; $b[':rid'] = $rid; }
        if (scalar($sql, $b)) $errors['fee_month'] = 'This student already has a fee for that month. Choose another month.';
    }
    // a student can join a contest only once
    if ($t === 'contest_participation' && empty($errors['c_id']) && empty($errors['s_id']) && !empty($vals['c_id']) && !empty($vals['s_id'])) {
        $sql = "SELECT COUNT(*) FROM " . tname('contest_participation') . " WHERE c_id = :c AND s_id = :s";
        $b = [':c' => $vals['c_id'], ':s' => $vals['s_id']];
        if ($rid) { $sql .= " AND ROWID <> CHARTOROWID(:rid)"; $b[':rid'] = $rid; }
        if (scalar($sql, $b)) $errors['s_id'] = 'This student is already registered in this contest.';
    }
    // PK of a non-identity table (shop.item_id) must be unique on add
    global $TABLES;
    $pk = $TABLES[$t]['pk'];
    if ($mode === 'add' && $pk && !$TABLES[$t]['identity'] && !isset($errors[$pk]) && ($vals[$pk] ?? '') !== '') {
        if (scalar("SELECT COUNT(*) FROM " . tname($t) . " WHERE $pk = :v", [':v' => $vals[$pk]]))
            $errors[$pk] = $TABLES[$t]['cols'][$pk]['label'] . ' already exists.';
    }
    return [$errors, $vals];
}

function dml_value_sql($d, $c) {
    return $d['type'] === 'date' ? "TO_DATE(:$c,'YYYY-MM-DD')" : ":$c";
}

function insert_row($t, $vals) {
    global $TABLES;
    $cols = []; $ph = []; $binds = [];
    $pk = $TABLES[$t]['pk'];
    if ($pk && $TABLES[$t]['identity'] === true) {   // data was inserted with manual ids, so use MAX+1 to avoid collisions
        $cols[] = $pk; $ph[] = ':pkv';
        $binds[':pkv'] = scalar("SELECT NVL(MAX($pk),0)+1 FROM " . tname($t));
    }
    foreach (editable_cols($t, 'add') as $c => $d) {
        $v = $vals[$c] ?? '';
        if ($v === '') { if (isset($d['default'])) $v = $d['default']; else $v = null; }
        $cols[] = $c; $ph[] = dml_value_sql($d, $c); $binds[":$c"] = $v;
    }
    run("INSERT INTO " . tname($t) . " (" . implode(',', $cols) . ") VALUES (" . implode(',', $ph) . ")", $binds, true);
}

function update_row($t, $vals, $rid) {
    $sets = []; $binds = [':rid' => $rid];
    foreach (editable_cols($t, 'edit') as $c => $d) {
        $v = $vals[$c] ?? '';
        $sets[] = "$c = " . dml_value_sql($d, $c);
        $binds[":$c"] = ($v === '') ? null : $v;
    }
    run("UPDATE " . tname($t) . " SET " . implode(', ', $sets) . " WHERE ROWID = CHARTOROWID(:rid)", $binds, true);
}

// ---------- form rendering ----------
function render_form($t, $vals, $errors, $mode) {
    foreach (editable_cols($t, $mode) as $c => $d) {
        $v = $vals[$c] ?? '';
        $req = !empty($d['req']) ? ' <span class="req">*</span>' : '';
        echo '<div class="field"><label for="' . $c . '">' . h($d['label']) . $req . '</label>';
        $attr = 'id="' . $c . '" name="' . $c . '"' . (!empty($d['req']) ? ' required' : '');
        switch ($d['type']) {
            case 'select':
                echo "<input type=\"text\" list=\"dl_$c\" autocomplete=\"off\" placeholder=\"Type or pick...\" $attr value=\"" . h($v) . '">';
                echo "<datalist id=\"dl_$c\">";
                foreach ($d['options'] as $o) echo '<option value="' . h($o) . '">';
                echo '</datalist>';
                break;
            case 'fk':
                $opts = fk_options($d);
                $labels = array_column($opts, 'L', 'V');
                $shown = ($v !== '' && isset($labels[$v])) ? $labels[$v] : $v;
                echo "<input type=\"text\" list=\"dl_$c\" autocomplete=\"off\" placeholder=\"Start typing a name...\" $attr value=\"" . h($shown) . '">';
                echo "<datalist id=\"dl_$c\">";
                foreach ($opts as $o) echo '<option value="' . h($o['L']) . '">';
                echo '</datalist>';
                echo '<small>Type a few letters - matching names appear; pick one.</small>';
                break;
            case 'date':
                echo "<input type=\"date\" $attr value=\"" . h($v) . '">';
                break;
            case 'number':
                $step = !empty($d['int']) ? '1' : 'any';
                $min = isset($d['min']) ? ' min="' . $d['min'] . '"' : '';
                echo "<input type=\"number\" step=\"$step\"$min $attr value=\"" . h($v) . '">';
                break;
            case 'email':
                echo "<input type=\"email\" maxlength=\"{$d['max']}\" $attr value=\"" . h($v) . '">';
                break;
            default:
                $max = isset($d['max']) ? ' maxlength="' . $d['max'] . '"' : '';
                echo "<input type=\"text\"$max $attr value=\"" . h($v) . '">';
        }
        if (isset($d['max'])) echo '<small>max ' . $d['max'] . ' characters</small>';
        if (isset($errors[$c])) echo '<div class="err">' . h($errors[$c]) . '</div>';
        echo '</div>';
    }
}

// search: true if ANY attribute of the row contains the text
function row_matches($row, $q) {
    if ($q === '') return true;
    foreach ($row as $k => $v) {
        if ($k === 'RID') continue;
        if ($v !== null && mb_stripos((string)$v, $q) !== false) return true;
    }
    return false;
}

function table_icon($t) {
    $i = ['membership'=>'🎫','staff'=>'👥','equipment'=>'🏋️','student'=>'🎓','payment'=>'💳','monthly_fee'=>'🗓️',
          'contest'=>'🏆','training'=>'💪','contest_participation'=>'🥇','shop'=>'🛒','sales_history'=>'📈'];
    return $i[$t] ?? '📄';
}
