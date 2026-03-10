<?php
session_start();
include "../config/db.php";

/* ✅ Redirect helper (keeps old inputs so form doesn't wipe) */
function back_with_error($msg, $first_name, $last_name, $email, $matric_number, $level, $department){
  $qs = http_build_query([
    "error" => $msg,
    "fn" => $first_name,
    "ln" => $last_name,
    "em" => $email,
    "mn" => $matric_number,
    "lv" => $level,
    "dp" => $department,
  ]);
  header("Location: student_signup.php?$qs");
  exit();
}


/* ✅ Block invalid method */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: student_signup.php?error=" . urlencode("Invalid request"));
  exit();
}


/* ✅ Collect + sanitize */
$first_name    = trim($_POST['first_name'] ?? '');
$last_name     = trim($_POST['last_name'] ?? '');
$email         = trim($_POST['email'] ?? '');
$matric_number = trim($_POST['matric_number'] ?? '');
$level         = trim($_POST['level'] ?? '');
$department    = trim($_POST['department'] ?? '');
$password      = (string)($_POST['password'] ?? '');
$confirm       = (string)($_POST['confirm_password'] ?? '');


$full_name = trim($first_name . " " . $last_name);


/* ✅ Required validation */
if ($first_name === '' || $last_name === '' || $email === '' || $matric_number === '' || $level === '' || $department === '' || $password === '' || $confirm === '') {
  back_with_error("Please fill in all fields", $first_name, $last_name, $email, $matric_number, $level, $department);
}


/* ✅ Email format */
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  back_with_error("Please enter a valid email address", $first_name, $last_name, $email, $matric_number, $level, $department);
}


/* ✅ Password length rule (6+) */
if (strlen($password) < 6) {
  back_with_error("Password must be at least 6 characters long", $first_name, $last_name, $email, $matric_number, $level, $department);
}


/* ✅ Password match */
if ($password !== $confirm) {
  back_with_error("Passwords do not match", $first_name, $last_name, $email, $matric_number, $level, $department);
}


/* ✅ Whitelist for level/department */
$validLevels = ["ND I","ND II","HND I","HND II"];
if (!in_array($level, $validLevels, true)) {
  back_with_error("Invalid level selected", $first_name, $last_name, $email, $matric_number, $level, $department);
}


$validDepartments = ["Computer Science","SWD","NCC"];
if (!in_array($department, $validDepartments, true)) {
  back_with_error("Invalid department selected", $first_name, $last_name, $email, $matric_number, $level, $department);
}


/* ✅ Check unique email (prepared) */
$stmt = mysqli_prepare($conn, "SELECT id FROM students WHERE email = ? LIMIT 1");
if (!$stmt) {
  back_with_error("Database error. Please try again.", $first_name, $last_name, $email, $matric_number, $level, $department);
}
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res && mysqli_num_rows($res) > 0) {
  mysqli_stmt_close($stmt);
  back_with_error("Email already registered", $first_name, $last_name, $email, $matric_number, $level, $department);
}
mysqli_stmt_close($stmt);


/*
  ✅ Matric uniqueness rule (your requirement):
  - allow same matric string in another LEVEL (HND I vs HND II)
  - allow same matric string in another DEPARTMENT
  - year already inside matric_number string (2020 vs 2021 differs)
*/
$stmt = mysqli_prepare($conn, "
  SELECT id
  FROM students
  WHERE matric_number = ?
    AND department = ?
    AND level = ?
  LIMIT 1
");
if (!$stmt) {
  back_with_error("Database error. Please try again.", $first_name, $last_name, $email, $matric_number, $level, $department);
}
mysqli_stmt_bind_param($stmt, "sss", $matric_number, $department, $level);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res && mysqli_num_rows($res) > 0) {
  mysqli_stmt_close($stmt);
  back_with_error("Matric number already exists for this level and department", $first_name, $last_name, $email, $matric_number, $level, $department);
}
mysqli_stmt_close($stmt);


/* ✅ Hash password */
$hashed_password = password_hash($password, PASSWORD_DEFAULT);


/* ✅ Insert (prepared) */
$sql = "INSERT INTO students
        (first_name, last_name, full_name, email, matric_number, level, department, password)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";


$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
  back_with_error("Database error. Please try again.", $first_name, $last_name, $email, $matric_number, $level, $department);
}


mysqli_stmt_bind_param(
  $stmt,
  "ssssssss",
  $first_name,
  $last_name,
  $full_name,
  $email,
  $matric_number,
  $level,
  $department,
  $hashed_password
);


if (mysqli_stmt_execute($stmt)) {
  mysqli_stmt_close($stmt);
  header("Location: student_login.php?registered=1");
  exit();
}

mysqli_stmt_close($stmt);
back_with_error("Registration failed. Please try again.", $first_name, $last_name, $email, $matric_number, $level, $department);