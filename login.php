<?php
require 'includes/functions.php';
$setup = !q('SELECT COUNT(*) FROM users')->fetchColumn(); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); $name = trim($_POST['username'] ?? ''); $pass = $_POST['password'] ?? '';
    if (time() < ($_SESSION['lock'] ?? 0)) $error = 'Too many attempts. Wait one minute.';
    elseif ($setup) {
        if ($name !== '' && strlen($pass) >= 8) { q("INSERT INTO users(full_name,username,password,role) VALUES('Administrator',?,?,'Admin')", [$name, password_hash($pass, PASSWORD_DEFAULT)]); go('login.php'); }
        $error = 'Enter a username and a password of 8+ characters.';
    } else {
        $u = q("SELECT * FROM users WHERE username=? AND role=? AND status='Active'", [$name, $_POST['role'] ?? ''])->fetch();
        if ($u && password_verify($pass, $u['password'])) { session_regenerate_id(true); $_SESSION = ['uid' => $u['id'], 'seen' => time()]; log_it("$name logged in"); go('dashboard.php'); }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock'] = time() + 60; $_SESSION['fails'] = 0; }
        $error = 'Wrong username, password or role.';
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Log in</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/style.css" rel="stylesheet"></head>
<body class="login"><form method="post" class="panel"><h1><?= $setup ? 'Create the admin account' : 'Post office login' ?></h1>
<?= $error ? "<div class='alert alert-danger'>" . e($error) . '</div>' : '' ?><?= csrf() ?>
<label class="d-block mb-2">Username<input name="username" class="form-control" required></label>
<label class="d-block mb-2">Password<input type="password" name="password" class="form-control" required></label>
<?php if (!$setup): ?><label class="d-block mb-3">Role<select name="role" class="form-select"><option>Admin</option><option>Staff</option></select></label><?php endif ?>
<button class="btn btn-primary w-100"><?= $setup ? 'Create account' : 'Log in' ?></button></form></body></html>
