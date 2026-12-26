<?php
require 'includes/functions.php';
$u = user(); $office = ['office_name' => 'Post office name', 'address' => 'Office address', 'contact' => 'Contact number', 'email' => 'Email', 'info' => 'Office information'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); $form = $_POST['form'] ?? '';
    if ($form === 'office' && is_admin() && trim($_POST['office_name'] ?? '') !== '') {
        q('UPDATE office_settings SET office_name=?,address=?,contact=?,email=?,info=?,updated_by=? WHERE id=1', [...array_map(fn($k) => trim($_POST[$k] ?? ''), array_keys($office)), $u['id']]);
        flash('Office details saved.');
    } elseif ($form === 'profile' && trim($_POST['full_name'] ?? '') !== '') {
        q('UPDATE users SET full_name=? WHERE id=?', [trim($_POST['full_name']), $u['id']]); flash('Profile saved.');
    } elseif ($form === 'password' && password_verify($_POST['current'] ?? '', $u['password']) && strlen($_POST['new'] ?? '') >= 8) {
        q('UPDATE users SET password=? WHERE id=?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); flash('Password changed.');
    } else flash('Not saved. Fill the required fields; a new password needs 8+ characters and the correct current password.', 'danger');
    go('settings.php');
}
head('Settings');
$box = function ($form, $title, $fields) { echo "<form method='post' class='panel'><h3>$title</h3>" . csrf() . "<input type='hidden' name='form' value='$form'>";
    foreach ($fields as $name => [$label, $type, $val]) echo "<label class='d-block mb-2'>$label<input class='form-control' name='$name' type='$type' value='" . e($val) . "'></label>";
    echo "<button class='btn btn-primary'>Save</button></form>"; };
if (is_admin()) { $o = q('SELECT * FROM office_settings WHERE id=1')->fetch(); $f = []; foreach ($office as $k => $l) $f[$k] = [$l, 'text', $o[$k]]; $box('office', 'Office', $f); }
$box('profile', 'Profile', ['full_name' => ['Full name', 'text', $u['full_name']]]);
$box('password', 'Change password', ['current' => ['Current password', 'password', ''], 'new' => ['New password', 'password', '']]);
foot();
