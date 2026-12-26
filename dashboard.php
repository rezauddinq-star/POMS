<?php
require 'includes/functions.php';
head(is_admin() ? 'Admin dashboard' : 'Staff dashboard');
$n = fn($sql) => q($sql)->fetchColumn();
$cards = ['Customers' => $n('SELECT COUNT(*) FROM customers'), 'Letters' => $n('SELECT COUNT(*) FROM letters'), 'Parcels' => $n('SELECT COUNT(*) FROM parcels'), 'Money transfers' => $n('SELECT COUNT(*) FROM money_transfers')];
if (is_admin()) $cards['Employees'] = $n('SELECT COUNT(*) FROM employees');
foreach (['Delivered items' => "status='Delivered'", 'Pending items' => "status IN('Registered','In Transit')"] as $k => $w) $cards[$k] = $n("SELECT (SELECT COUNT(*) FROM letters WHERE $w)+(SELECT COUNT(*) FROM parcels WHERE $w)");
$cards["Today's transactions"] = $n('SELECT COUNT(*) FROM money_transfers WHERE reg_date=CURDATE()');
echo '<div class="cards">'; foreach ($cards as $k => $v) echo "<div class='stat'><b>$v</b>$k</div>"; echo '</div><div class="row g-3">';
function bars($title, $sql) {
    $d = q($sql)->fetchAll(PDO::FETCH_KEY_PAIR); $max = max([1, ...array_values($d)]);
    echo "<div class='col-lg-6'><div class='panel'><h3>$title</h3>";
    foreach ($d as $k => $v) echo "<div class='bar'><span>" . e($k) . "</span><i style='width:" . ($v / $max * 55) . "%'></i>" . e($v) . '</div>';
    echo ($d ? '' : 'No data yet.') . '</div></div>';
}
$since = "reg_date>=DATE_FORMAT(CURDATE()-INTERVAL 5 MONTH,'%Y-%m-01')";
bars('Items per month', "SELECT DATE_FORMAT(reg_date,'%Y-%m') k,COUNT(*) FROM (SELECT reg_date FROM letters UNION ALL SELECT reg_date FROM parcels) t WHERE $since GROUP BY k ORDER BY k");
bars('Money transferred per month (Rs)', "SELECT DATE_FORMAT(reg_date,'%Y-%m') k,SUM(amount) FROM money_transfers WHERE $since AND status<>'Cancelled' GROUP BY k ORDER BY k");
bars('Letters by status', 'SELECT status,COUNT(*) FROM letters GROUP BY status');
bars('Parcels by status', 'SELECT status,COUNT(*) FROM parcels GROUP BY status');
echo '<div class="col-lg-6"><div class="panel"><h3>Recent transactions</h3><table class="table">';
foreach (q('SELECT transaction_no,total,status FROM money_transfers ORDER BY id DESC LIMIT 5') as $r) echo '<tr><td>' . e($r['transaction_no']) . '</td><td>Rs ' . e($r['total']) . '</td><td>' . e($r['status']) . '</td></tr>';
echo '</table></div></div><div class="col-lg-6"><div class="panel"><h3>Recent activities</h3><table class="table">';
$mine = is_admin() ? 0 : (int)user()['id'];
foreach (q('SELECT action,created_at FROM activity_logs WHERE ?=0 OR user_id=? ORDER BY id DESC LIMIT 6', [$mine, $mine]) as $r) echo '<tr><td>' . e($r['action']) . '</td><td>' . e($r['created_at']) . '</td></tr>';
echo '</table></div></div></div>';
foot();
