<?php
session_start();

// Pastikan logout hanya diproses melalui POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

// Hapus semua data session
$_SESSION = [];

// Hancurkan session
session_destroy();

// Kembali ke halaman login
header("Location: login.php");
exit;
?>