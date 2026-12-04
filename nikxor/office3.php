<?php
/**
 * Office 3 Personal Admin Panel Entry Point
 */
$qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
header('Location: admin/secret_panel_786.php' . $qs);
exit;
