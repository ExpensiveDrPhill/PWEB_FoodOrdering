<?php
require_once __DIR__ . '/auth.php';
header('Location: ' . (is_logged_in() ? role_home(current_user()['role']) : 'login.php'));
exit;
