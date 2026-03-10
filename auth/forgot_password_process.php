<?php
session_start();
include "../config/db.php";


/* ✅ SHOW ERRORS ONLY IN DEVELOPMENT (keep commented in production) */
// error_reporting(E_ALL);
// ini_set('display_errors', 1);


function back($msg, $email = ''){
  $qs = http_build_query([
    "error" => $msg,
    "em"    => $email,   // ✅ keep email so it doesn't wipe
  ]);
  header("Location: forgot_password.php?$qs");
  exit();
}


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  back("Invalid request");
}


$email    = trim($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');
$confirm  = (string)($_POST['confirm_password'] ?? '');


if ($email === '' || $password === '' || $confirm === '') {
  back("Please fill in all fields", $email);
}


/* ✅ Email format */
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  back("Please enter a valid email address", $email);
}


/* ✅ password length */
if (strlen($password) < 6) {
  back("Password must be at least 6 characters long", $email);
}


/* ✅ match */
if ($password !== $confirm) {
  back("Passwords do not match", $email);
}


/* ✅ check email exists (prepared) */
$stmt = mysqli_prepare($conn, "SELECT id FROM students WHERE email = ? LIMIT 1");
if (!$stmt) {
  back("Database error. Please try again.", $email);
}
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res  = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);


if (!$user) {
  back("Email not found", $email);
}


/* ✅ hash + update password (prepared) */
$hashed = password_hash($password, PASSWORD_DEFAULT);


$stmt = mysqli_prepare($conn, "UPDATE students SET password = ? WHERE email = ?");
if (!$stmt) {
  back("Database error. Please try again.", $email);
}
mysqli_stmt_bind_param($stmt, "ss", $hashed, $email);


if (!mysqli_stmt_execute($stmt)) {
  mysqli_stmt_close($stmt);
  back("Password reset failed. Try again.", $email);
}


mysqli_stmt_close($stmt);


/* ✅ success → go to login page */
header("Location: student_login.php?success=" . urlencode("Password reset successful. Please login."));
exit();