<?php

// Load application configuration and auth
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

// Only allow admin or iqac roles
requireRole(['admin', 'iqac']);

// Seamlessly redirect to the full analytics & reporting dashboard
header('Location: ' . BASE_URL . '/reports/dashboard.php');
exit;