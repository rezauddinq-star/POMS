<?php
require 'includes/functions.php';
$types = array_filter(array_keys(modules()), fn($t) => $t !== 'users' && can($t, 'view'));
$t = in_array($_GET['t'] ?? '', $types, true) ? $_GET['t'] : 'letters';
$from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d'); $s = trim($_GET['s'] ?? '');
head('Reports');
echo '<form class="panel row g-2 no-print"><div class="col-md-3"><select name="t" class="form-select">';
foreach ($types as $x) echo "<option value='$x'" . ($x === $t ? ' selected' : '') . '>' . modules()[$x]['title'] . '</option>';
echo '</select></div>';
foreach (['from' => $from, 'to' => $to] as $k => $v) echo "<div class='col-md-2'><input type='date' name='$k' class='form-control' value='" . e($v) . "'></div>";
$today = date('Y-m-d');
echo "<div class='col-md-3'><input name='s' class='form-control' placeholder='Search' value='" . e($s) . "'></div><div class='col-md-2'><button class='btn btn-primary'>Show report</button></div>
<div><a href='reports.php?t=$t&from=$today&to=$today'>Daily report</a> | <a href='reports.php?t=$t'>Monthly report</a></div></form>";
$fields = modules()[$t]['fields']; $cols = array_keys($fields);
if (isset(modules()[$t]['code'])) array_unshift($cols, modules()[$t]['code'][0]);
if ($t === 'money_transfers') $cols[] = 'total';
$rows = q("SELECT * FROM $t WHERE reg_date BETWEEN ? AND ? AND CONCAT_WS(' '," . implode(',', $cols) . ") LIKE ? ORDER BY reg_date", [$from, $to, "%$s%"])->fetchAll();
echo '<div class="panel"><h3>' . modules()[$t]['title'] . ' report, ' . e($from) . ' to ' . e($to) . ' (' . count($rows) . ' records)</h3><button class="btn btn-outline-primary no-print" onclick="print()">Print or save as PDF</button><div class="table-responsive"><table class="table table-sm"><tr>';
foreach ($cols as $c) echo '<th>' . e(ucfirst(str_replace('_', ' ', $c))) . '</th>';
foreach ($rows as $r) { echo '</tr><tr>'; foreach ($cols as $c) echo '<td>' . e($r[$c]) . '</td>'; }
echo '</tr></table></div></div>';
foot();
