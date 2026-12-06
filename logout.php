<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

logout_user();
session_start();
session_regenerate_id(true);
set_flash('success', 'You have been signed out.');
redirect(base_url('index.php'));