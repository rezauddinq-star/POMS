<?php
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
require __DIR__ . '/../config/database.php';

function q($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go($url) { header("Location: $url"); exit; }
function csrf() { $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }
function check_csrf() { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(403); exit('Session expired. Go back and reload the page.'); } }
function flash($msg, $type = 'success') { $_SESSION['flash'] = [$msg, $type]; }
function log_it($action) { q('INSERT INTO activity_logs(user_id,action) VALUES(?,?)', [$_SESSION['uid'], $action]); }
function deny() { http_response_code(403); exit('Access denied. <a href="dashboard.php">Back to dashboard</a>'); }

/* Reloads the user on every request, so deactivation and role changes apply at once. */
function user() {
    static $u;
    if ($u) return $u;
    if (time() - ($_SESSION['seen'] ?? 0) > 1800) go('logout.php');
    $u = q("SELECT * FROM users WHERE id=? AND status='Active'", [$_SESSION['uid'] ?? 0])->fetch();
    if (!$u) go('logout.php');
    $_SESSION['seen'] = time();
    return $u;
}
function is_admin() { return user()['role'] === 'Admin'; }

function head($title) {
    $u = user(); $office = q('SELECT office_name FROM office_settings WHERE id=1')->fetchColumn();
    $menu = ['dashboard.php' => ['Dashboard', 'speedometer2'], 'module.php?m=customers' => ['Customers', 'people'],
        'module.php?m=letters' => ['Letters', 'envelope'], 'module.php?m=parcels' => ['Parcels', 'box-seam'],
        'module.php?m=money_transfers' => ['Money transfers', 'cash-stack'], 'reports.php' => ['Reports', 'bar-chart']];
    if (is_admin()) $menu += ['module.php?m=employees' => ['Employees', 'person-badge'], 'module.php?m=users' => ['Users', 'shield-lock']];
    $menu['settings.php'] = ['Settings', 'gear'];
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet"></head><body><aside id="side"><h1><i class="bi bi-mailbox2"></i> ' . e($office) . '</h1><nav>';
    foreach ($menu as $url => [$label, $icon]) echo "<a href='$url'><i class='bi bi-$icon'></i> $label</a>";
    echo '</nav></aside><main><header><button id="toggle" class="btn btn-light d-lg-none" aria-label="Menu"><i class="bi bi-list"></i></button><h2>' . e($title) . '</h2>
<span class="ms-auto">' . e($u['full_name']) . ' (' . $u['role'] . ')</span>
<form method="post" action="logout.php">' . csrf() . '<button class="btn btn-outline-primary btn-sm">Log out</button></form></header>';
    if (isset($_SESSION['flash'])) { [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']); echo "<div class='alert alert-$t'>" . e($m) . '</div>'; }
}
function foot() { echo '</main><script src="assets/js/app.js"></script></body></html>'; }

/* Field format: column => [label, type or options]. Append ? to a type to make it optional. */
function modules() {
    $person = ['full_name' => ['Full name', 'text'], 'cnic' => ['CNIC', 'cnic'], 'phone' => ['Phone', 'tel'], 'email' => ['Email', 'email?'], 'address' => ['Address', 'textarea']];
    $mail = ['sender_name' => ['Sender name', 'text'], 'sender_address' => ['Sender address', 'textarea'], 'receiver_name' => ['Receiver name', 'text'], 'receiver_address' => ['Receiver address', 'textarea']];
    $end = ['charges' => ['Charges (Rs)', 'number'], 'reg_date' => ['Registration date', 'date'], 'status' => ['Delivery status', ['Registered', 'In Transit', 'Delivered', 'Returned']]];
    return [
        'customers' => ['title' => 'Customers', 'fields' => $person + ['reg_date' => ['Registration date', 'date']]],
        'employees' => ['title' => 'Employees', 'fields' => $person + ['designation' => ['Designation', 'text'], 'salary' => ['Salary (Rs)', 'number'], 'reg_date' => ['Joining date', 'date']]],
        'letters' => ['title' => 'Letters', 'code' => ['tracking_no', 'LTR'], 'fields' => $mail + ['letter_type' => ['Letter type', ['Ordinary', 'Registered', 'Urgent']]] + $end],
        'parcels' => ['title' => 'Parcels', 'code' => ['tracking_no', 'PCL'], 'fields' => $mail + ['weight' => ['Weight (kg)', 'number'], 'parcel_type' => ['Parcel type', ['Document', 'Box', 'Fragile']]] + $end],
        'money_transfers' => ['title' => 'Money transfers', 'code' => ['transaction_no', 'MT'], 'fields' => ['sender_name' => ['Sender name', 'text'], 'sender_cnic' => ['Sender CNIC', 'cnic'], 'receiver_name' => ['Receiver name', 'text'], 'receiver_cnic' => ['Receiver CNIC', 'cnic'], 'amount' => ['Amount (Rs)', 'number'], 'charges' => ['Service charges (Rs)', 'number'], 'reg_date' => ['Transaction date', 'date'], 'status' => ['Payment status', ['Pending', 'Paid', 'Cancelled']]]],
        'users' => ['title' => 'Users', 'fields' => ['full_name' => ['Full name', 'text'], 'username' => ['Username', 'text'], 'password' => ['Password (8+ characters)', 'password'], 'role' => ['Role', ['Staff', 'Admin']], 'status' => ['Account', ['Active', 'Inactive']]]],
    ];
}
/* Staff: register and view everything permitted; edit letters and parcels; never delete. */
function can($m, $action) {
    if (is_admin()) return true;
    if (in_array($m, ['users', 'employees']) || $action === 'delete') return false;
    return $action !== 'edit' || in_array($m, ['letters', 'parcels']);
}
