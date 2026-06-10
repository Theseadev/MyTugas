<?php
session_start(); // Mulai session agar bisa dihapus
session_unset(); // Kosongkan semua variabel session
session_destroy(); // Hancurkan session-nya

// Arahkan kembali ke halaman login
header("Location: login.php");
exit();
?>