<?php
/**
 * Logout Handler
 * Menghapus session dan mengembalikan ke halaman login.
 */
session_start();
session_destroy();
header("Location: login.php");
exit;
?>
