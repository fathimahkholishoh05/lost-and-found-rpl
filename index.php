<?php

require_once 'config.php';

if (empty($_SESSION['id'])) {

    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {

    header('Location: dashboard_admin.php');
} else {
    header('Location: dashboard_user.php');
}

exit;

?>
