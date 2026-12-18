<?php
require_once __DIR__ . '/includes/auth_middleware.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}
redirect('auth/login.php');