<?php
session_start();
$_SESSION = [];
session_destroy();
header("Location: lecturer_login.php");
exit();
