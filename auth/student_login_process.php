<?php
session_start();
include "../config/db.php";


/* ✅ SHOW ERRORS ONLY IN DEVELOPMENT (keep commented in production) */
// error_reporting(E_ALL);
// ini_set('display_errors', 1);


/* ✅ Redirect helper: keeps email so the form doesn't wipe */
function go($msg, $email = ''){
  $qs = http_build_query([
    "error" => $msg,
    "em"    => $email,
  ]);
  header("Location: student_login.php?$qs");
  exit();
}


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  go("Invalid request");
}


$email = trim($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');


if ($email === '' || $password === '') {
  go("Please fill in all fields", $email);
}


/* Optional: validate email format */
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  go("Please enter a valid email address", $email);
}


/* ✅ Fetch securely */
$stmt = mysqli_prepare($conn, "SELECT id, first_name, full_name, password FROM students WHERE email = ? LIMIT 1");
if (!$stmt) {
  go("Database error. Please try again.", $email);
}


mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);


if (!$student) {
  go("Email not found", $email);
}


if (!password_verify($password, $student['password'])) {
  go("Incorrect password", $email);
}


/* ✅ Login successful — create session */
$_SESSION['student_id'] = (int)$student['id'];
$_SESSION['first_name'] = $student['first_name'] ?? 'Student';
$_SESSION['full_name']  = $student['full_name'] ?? ($_SESSION['first_name']);


/* ✅ Redirect */
header("Location: ../student/homepage.php");
exit();