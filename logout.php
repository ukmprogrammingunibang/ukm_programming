<?php
session_start();
session_destroy();
// Hapus cookie remember
setcookie('remember_nim', '', time() - 3600, "/");
header('Location: login.php');
exit();
?>