<?php
/**
 * public/index.php
 * Entry point: redirect ke dashboard.php (jika sudah login) atau login.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    redirect('./dashboard.php');
}

redirect('./login.php');
