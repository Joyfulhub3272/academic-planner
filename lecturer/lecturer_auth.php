<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['lecturer_db_id'])) {
    header("Location: lecturer_login.php");
    exit();
}
