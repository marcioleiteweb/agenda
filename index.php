<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/admin.php');
    } else {
        redirect('agendar.php');
    }
} else {
    redirect('login.php');
}
?>