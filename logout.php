<?php
/** Logs out. Accepts only the form in the sidebar, so a link cannot log someone out. */
require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_logged_in()) {
    redirect('login.php');
}

verify_csrf(dashboard_path());
logout();
redirect('login.php?logged_out=1');
