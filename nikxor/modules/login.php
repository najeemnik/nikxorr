<?php
/**
 * NiKXor - Business & Inventory Management System
 * Login is disabled; direct redirect to business dashboard.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

redirect(BASE_URL . 'index.php');
exit;
