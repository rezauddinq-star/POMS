<?php
require 'includes/functions.php';
$_SESSION = [];
setcookie(session_name(), '', time() - 3600, '/');
session_destroy();
go('login.php');
