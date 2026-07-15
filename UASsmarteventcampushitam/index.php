<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: dashboardadmin.php');
    } else {
        header('Location: dashboaruser.php');
    }
} else {
    header('Location: login.php');
}
exit;
