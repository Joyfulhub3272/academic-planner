<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

$student_id = (int)($_SESSION['student_id'] ?? 0);
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: exam_timetable_full.php?error=" . urlencode("Invalid record selected."));
    exit();
}

// Prepared delete (safer than raw query)
$stmt = mysqli_prepare($conn, "DELETE FROM exam_timetable WHERE id=? AND student_id=? LIMIT 1");
if (!$stmt) {
    header("Location: exam_timetable_full.php?error=" . urlencode("Database error. Try again."));
    exit();
}

mysqli_stmt_bind_param($stmt, "ii", $id, $student_id);
mysqli_stmt_execute($stmt);

$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected === 1) {
    header("Location: exam_timetable_full.php?success=" . urlencode("deleted"));
    exit();
} else {
    // Either record not found or not yours
    header("Location: exam_timetable_full.php?error=" . urlencode("Delete failed. Record not found."));
    exit();
}