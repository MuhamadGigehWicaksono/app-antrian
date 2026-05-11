<?php
require_once 'auth_check.php';
// auth_check.php sudah update $_SESSION['last_activity']
echo json_encode(['ok' => true]);