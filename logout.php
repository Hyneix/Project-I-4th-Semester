<?php
session_start();

unset($_SESSION['user_id']);
unset($_SESSION['full_name']);
unset($_SESSION['email']);
unset($_SESSION['after_login']);

header("Location: index.php");
exit();
?>