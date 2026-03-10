<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

function back_with_error($id, $msg, $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes){
    $qs = http_build_query([
        "error" => $msg,
        "type"  => $type,
        "cc"    => $course_code,
        "ct"    => $course_title,
        "d"     => $deadline_date,
        "s"     => $start_time,
        "e"     => $end_time,
        "n"     => $notes,
    ]);
    header("Location: tests_edit.php?id=" . (int)$id . "&" . $qs);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: tests_full.php");
    exit();
}

$student_id = (int)($_SESSION['student_id'] ?? 0);
$id         = (int)($_POST['id'] ?? 0);

$type          = trim($_POST['type'] ?? '');
$course_code   = trim($_POST['course_code'] ?? '');
$course_title  = trim($_POST['course_title'] ?? '');
$deadline_date = trim($_POST['deadline_date'] ?? '');
$start_time    = trim($_POST['start_time'] ?? '');
$end_time      = trim($_POST['end_time'] ?? '');
$notes         = trim($_POST['notes'] ?? '');

$allowed_types = ["Test", "Assignment", "Practical"];

if ($student_id <= 0 || $id <= 0) {
    header("Location: tests_full.php?error=" . urlencode("Invalid request."));
    exit();
}

/* ✅ Required */
if ($type === '' || $course_code === '' || $course_title === '' || $deadline_date === '' || $start_time === '' || $end_time === '') {
    back_with_error($id, "Please fill in all required fields", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Type whitelist */
if (!in_array($type, $allowed_types, true)) {
    back_with_error($id, "Invalid type selected", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Date format check (expects YYYY-MM-DD) */
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline_date)) {
    back_with_error($id, "Invalid deadline date format", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Past date block (server-side) */
$today = date("Y-m-d");
if (strtotime($deadline_date) < strtotime($today)) {
    back_with_error($id, "Deadline date cannot be in the past", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Normalize time: allow HH:MM or HH:MM:SS, store as HH:MM */
$start_time = substr($start_time, 0, 5);
$end_time   = substr($end_time, 0, 5);

/* ✅ Time format check */
if (!preg_match('/^\d{2}:\d{2}$/', $start_time) || !preg_match('/^\d{2}:\d{2}$/', $end_time)) {
    back_with_error($id, "Invalid time format", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Compare times safely */
$startTs = strtotime("1970-01-01 $start_time");
$endTs   = strtotime("1970-01-01 $end_time");
if ($startTs === false || $endTs === false) {
    back_with_error($id, "Invalid time selected", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}
if ($endTs <= $startTs) {
    back_with_error($id, "End time must be later than start time", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Compute day server-side */
$deadline_day = date("l", strtotime($deadline_date));

/* ✅ Update using prepared statement */
$sql = "UPDATE tests_assignments SET
        type=?,
        course_code=?,
        course_title=?,
        deadline_date=?,
        deadline_day=?,
        start_time=?,
        end_time=?,
        notes=?
        WHERE id=? AND student_id=?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    back_with_error($id, "Database error: failed to prepare statement", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

mysqli_stmt_bind_param(
    $stmt,
    "ssssssssii",
    $type,
    $course_code,
    $course_title,
    $deadline_date,
    $deadline_day,
    $start_time,
    $end_time,
    $notes,
    $id,
    $student_id
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: tests_full.php?success=updated");
    exit();
}

$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

back_with_error($id, "DB Error: " . $err, $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
