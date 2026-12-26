<?php
require 'includes/functions.php';
$m = $_GET['m'] ?? ''; $mod = modules()[$m] ?? null;
if (!$mod) go('dashboard.php');
if (!can($m, 'view')) deny();
$fields = $mod['fields']; $id = (int)($_GET['id'] ?? 0); $a = $_GET['a'] ?? 'list'; $errors = [];
$row = $id ? q("SELECT * FROM $m WHERE id=?", [$id])->fetch() : [];
if ($id && !$row) go("module.php?m=$m");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if ($a === 'delete') {
        if (!can($m, 'delete') || !$id) deny();
        if ($m === 'users' && $id === (int)user()['id']) flash('You cannot delete your own account.', 'danger');
        else { q("DELETE FROM $m WHERE id=?", [$id]); log_it("Deleted $m #$id"); flash('Record deleted.'); }
        go("module.php?m=$m");
    }
    if (!can($m, $id ? 'edit' : 'add')) deny();
    $data = [];
    foreach ($fields as $col => [$label, $type]) {
        $v = trim($_POST[$col] ?? ''); $optional = false;
        if (is_string($type)) { $optional = str_ends_with($type, '?'); $type = rtrim($type, '?'); }
        if ($type === 'password') {
            if ($v === '' && $id) continue;
            if (strlen($v) < 8) $errors[] = 'Password needs at least 8 characters.';
            $v = password_hash($v, PASSWORD_DEFAULT);
        } elseif ($v === '') { if (!$optional) $errors[] = "$label is required."; else $v = null; }
        elseif (is_array($type) && !in_array($v, $type, true)) $errors[] = "Choose a valid $label.";
        elseif ($type === 'number' && (!is_numeric($v) || $v < 0)) $errors[] = "$label must be 0 or more.";
        elseif ($type === 'cnic' && !preg_match('/^\d{5}-\d{7}-\d$/', $v)) $errors[] = "$label format: 12345-1234567-1.";
        elseif ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = "Enter a valid email.";
        elseif ($type === 'tel' && !preg_match('/^\+?[\d -]{7,18}$/', $v)) $errors[] = "Enter a valid phone number.";
        elseif ($type === 'date' && date('Y-m-d', strtotime($v) ?: 0) !== $v) $errors[] = "Enter a valid $label.";
        $data[$col] = $v;
    }
    if ($m === 'users' && $id === (int)user()['id'] && ($data['role'] !== 'Admin' || $data['status'] !== 'Active')) $errors[] = 'You cannot demote or deactivate yourself.';
    if (!$errors) {
        try {
            if ($id) q("UPDATE $m SET " . implode(',', array_map(fn($c) => "$c=?", array_keys($data))) . " WHERE id=?", [...array_values($data), $id]);
            else {
                if (isset($mod['code'])) $data[$mod['code'][0]] = $mod['code'][1] . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
                if ($m !== 'users') $data['created_by'] = user()['id'];
                q("INSERT INTO $m(" . implode(',', array_keys($data)) . ') VALUES(' . implode(',', array_fill(0, count($data), '?')) . ')', array_values($data));
            }
            log_it(($id ? 'Updated' : 'Added') . " $m record");
            flash('Record saved.' . (!$id && isset($mod['code']) ? ' Number: ' . $data[$mod['code'][0]] : ''));
            go("module.php?m=$m");
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $errors[] = 'That CNIC, username or number already exists.';
        }
    }
    $row = $_POST + $row;
}
head($mod['title']);
foreach ($errors as $er) echo '<div class="alert alert-danger">' . e($er) . '</div>';

if (($a === 'add' && can($m, 'add')) || ($a === 'edit' && $id && can($m, 'edit'))) {
    echo '<form method="post" class="panel row g-3">' . csrf();
    foreach ($fields as $col => [$label, $type]) {
        $optional = is_string($type) && str_ends_with($type, '?'); if (is_string($type)) $type = rtrim($type, '?');
        $val = e($type === 'password' ? '' : ($row[$col] ?? ($type === 'date' ? date('Y-m-d') : '')));
        $req = $optional || ($type === 'password' && $id) ? '' : 'required';
        echo "<label class='col-md-6'>" . e($label);
        if (is_array($type)) { echo "<select name='$col' class='form-select'>"; foreach ($type as $o) echo '<option' . ($val === $o ? ' selected' : '') . ">$o</option>"; echo '</select>'; }
        elseif ($type === 'textarea') echo "<textarea name='$col' class='form-control' $req>$val</textarea>";
        else echo "<input name='$col' class='form-control' value='$val' $req type='" . ($type === 'cnic' ? 'text' : $type) . "'" . ($type === 'number' ? " step='0.01' min='0'" : '') . ($type === 'cnic' ? " placeholder='12345-1234567-1'" : '') . '>';
        echo '</label>';
    }
    echo "<div><button class='btn btn-primary'>Save record</button> <a class='btn btn-light' href='module.php?m=$m'>Cancel</a></div></form>";
} elseif ($a === 'view' && $id) {
    echo '<div class="panel"><table class="table">';
    foreach ($row as $k => $v) if (!in_array($k, ['password', 'created_by'])) echo '<tr><th>' . e(ucfirst(str_replace('_', ' ', $k))) . '</th><td>' . e($v) . '</td></tr>';
    echo "</table><button class='btn btn-primary' onclick='print()'>Print</button> <a class='btn btn-light' href='module.php?m=$m'>Back</a></div>";
} else {
    $search = trim($_GET['s'] ?? ''); $page = max(1, (int)($_GET['p'] ?? 1));
    $cols = array_keys(array_filter($fields, fn($f) => !in_array($f[1], ['textarea', 'password', 'email?'])));
    if (isset($mod['code'])) array_unshift($cols, $mod['code'][0]);
    if ($m === 'money_transfers') $cols[] = 'total';
    $where = 'WHERE CONCAT_WS(" ",id,' . implode(',', $cols) . ') LIKE ?'; $p = ["%$search%"];
    $pages = max(1, ceil(q("SELECT COUNT(*) FROM $m $where", $p)->fetchColumn() / 10));
    $rows = q("SELECT * FROM $m $where ORDER BY id DESC LIMIT 10 OFFSET " . (($page - 1) * 10), $p);
    echo "<div class='panel'><form class='d-flex gap-2 mb-3'><input type='hidden' name='m' value='$m'><input name='s' class='form-control' placeholder='Search' value='" . e($search) . "'><button class='btn btn-outline-primary'>Search</button>";
    if (can($m, 'add')) echo "<a class='btn btn-primary text-nowrap' href='module.php?m=$m&a=add'>Add new</a>";
    echo '</form><div class="table-responsive"><table class="table table-hover align-middle"><tr><th>ID</th>';
    foreach ($cols as $c) echo '<th>' . e(ucfirst(str_replace('_', ' ', $c))) . '</th>';
    echo '<th>Actions</th></tr>';
    $none = true;
    foreach ($rows as $r) {
        $none = false; $link = "module.php?m=$m&id={$r['id']}";
        echo "<tr><td>{$r['id']}</td>"; foreach ($cols as $c) echo '<td>' . e($r[$c]) . '</td>';
        echo "<td class='text-nowrap'><a class='btn btn-sm btn-light' href='$link&a=view'>View</a> ";
        if (can($m, 'edit')) echo "<a class='btn btn-sm btn-light' href='$link&a=edit'>Edit</a> ";
        if (can($m, 'delete')) echo "<form method='post' action='$link&a=delete' class='d-inline' data-confirm='Delete this record?'>" . csrf() . "<button class='btn btn-sm btn-outline-danger'>Delete</button></form>";
        echo '</td></tr>';
    }
    if ($none) echo '<tr><td colspan="20">No records found.</td></tr>';
    echo '</table></div>';
    for ($i = 1; $i <= $pages; $i++) echo "<a class='btn btn-sm " . ($i === $page ? 'btn-primary' : 'btn-light') . "' href='module.php?m=$m&p=$i&s=" . urlencode($search) . "'>$i</a> ";
    echo '</div>';
}
foot();
