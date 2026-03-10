<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: exam_timetable_full.php");
    exit();
}

$student_id = (int)$_SESSION['student_id'];
$id = (int)($_POST['id'] ?? 0);

$course_code  = trim($_POST['course_code'] ?? '');
$course_title = trim($_POST['course_title'] ?? '');
$exam_date    = trim($_POST['exam_date'] ?? '');
$start_time   = trim($_POST['start_time'] ?? '');
$end_time     = trim($_POST['end_time'] ?? '');
$venue        = trim($_POST['venue'] ?? '');

// helper: redirect back to edit with error + keep old input
function back_with_error($id, $msg, $old = []) {
    $_SESSION['exam_edit_old'] = $old;       // store previous inputs
    $_SESSION['exam_edit_error'] = $msg;     // store message
    header("Location: exam_timetable_edit.php?id=" . (int)$id);
    exit();
}

if ($id <= 0) {
    header("Location: exam_timetable_full.php");
    exit();
}

// keep old values for refill
$old = [
    'course_code' => $course_code,
    'course_title' => $course_title,
    'exam_date' => $exam_date,
    'start_time' => $start_time,
    'end_time' => $end_time,
    'venue' => $venue,
];

if ($course_code === '' || $course_title === '' || $exam_date === '' || $start_time === '' || $end_time === '') {
    back_with_error($id, "Please fill in all required fields.", $old);
}

// ✅ Reject past date (today allowed)
$today = date('Y-m-d');
if ($exam_date < $today) {
    back_with_error($id, "Exam date cannot be in the past.", $old);
}

// ✅ Time validation (string compare works for HH:MM format)
if ($end_time <= $start_time) {
    back_with_error($id, "End time must be later than start time.", $old);
}

// compute weekday (server-side truth)
$exam_day = date("l", strtotime($exam_date));

// ✅ Prepared statement (safer than manual escaping)
$sql = "UPDATE exam_timetable SET
        course_code=?,
        course_title=?,
        exam_date=?,
        exam_day=?,
        start_time=?,
        end_time=?,
        venue=?
        WHERE id=? AND student_id=?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    back_with_error($id, "DB Prepare Error: " . mysqli_error($conn), $old);
}

mysqli_stmt_bind_param(
    $stmt,
    "sssssssii",
    $course_code,
    $course_title,
    $exam_date,
    $exam_day,
    $start_time,
    $end_time,
    $venue,
    $id,
    $student_id
);

$ok = mysqli_stmt_execute($stmt);
$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

if ($ok) {
    unset($_SESSION['exam_edit_old'], $_SESSION['exam_edit_error']);
    header("Location: exam_timetable_full.php?success=updated");
    exit();
} else {
    back_with_error($id, "DB Error: " . $err, $old);
}
