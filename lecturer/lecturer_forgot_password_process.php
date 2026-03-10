<?php
session_start();
include "../config/db.php";




/* ✅ go back without clearing login */
function back($msg, $login = '')
{
    $_SESSION['fp_error'] = $msg;
    $_SESSION['fp_login'] = $login;


    header("Location: lecturer_forgot_password.php");
    exit();
}




$login = trim($_POST['login'] ?? '');
$p1    = $_POST['new_password'] ?? '';
$p2    = $_POST['confirm_password'] ?? '';




/* =========================
   validation
========================= */


if ($login === '' || $p1 === '' || $p2 === '') {
    back("All fields are required.", $login);
}


if (strlen($p1) < 6) {
    back("Password must be at least 6 characters.", $login);
}


if ($p1 !== $p2) {
    back("Passwords do not match.", $login);
}




/* =========================
   find lecturer
========================= */


$stmt = mysqli_prepare($conn, "
  SELECT id, must_change_password
  FROM lecturers
  WHERE lecturer_id=? OR email=?
  LIMIT 1
");


if (!$stmt) {
    back("Database error. Try again.", $login);
}


mysqli_stmt_bind_param($stmt, "ss", $login, $login);
mysqli_stmt_execute($stmt);


$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);


mysqli_stmt_close($stmt);


if (!$row) {
    back("Lecturer not found.", $login);
}




/* =========================
   update password
========================= */


$hash = password_hash($p1, PASSWORD_DEFAULT);


$up = mysqli_prepare(
    $conn,
    "UPDATE lecturers SET password=?, must_change_password=0 WHERE id=?"
);


if (!$up) {
    back("Database error. Try again.", $login);
}


mysqli_stmt_bind_param($up, "si", $hash, $row['id']);


$ok = mysqli_stmt_execute($up);


mysqli_stmt_close($up);


if (!$ok) {
    back("Failed to reset password. Try again.", $login);
}




/* =========================
   success
========================= */


$_SESSION['lect_login_error'] =
    "Password reset successful. Please login.";


header("Location: lecturer_login.php");
exit();