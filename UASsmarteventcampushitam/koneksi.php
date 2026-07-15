<?php
/**
 * File koneksi database - Smart Event Campus
 * Database ini HANYA menyimpan data akun (users).
 * Data event TIDAK disimpan di database, melainkan di file data_event.json
 * (dibuat & dikelola otomatis oleh dashboardadmin.php).
 *
 * SESUAIKAN bagian di bawah ini dengan pengaturan phpMyAdmin/XAMPP/Laragon kamu.
 */

session_start();

$db_host = 'localhost';
$db_name = 'smart_event_campus';
$db_user = 'root';   // username default XAMPP/Laragon biasanya "root"
$db_pass = '';       // password default XAMPP biasanya kosong

try {
    $koneksi = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass
    );
    $koneksi->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal. Pastikan MySQL aktif dan database 'smart_event_campus' sudah dibuat lewat database.txt. Detail: " . $e->getMessage());
}
