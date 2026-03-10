<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

$student_id = (int)($_SESSION['student_id'] ?? 0);
$id         = (int)($_GET['id'] ?? 0);

if ($student_id <= 0 || $id <= 0) {
    header("Location: tests_full.php?error=" . urlencode("Invalid request."));
    exit();
}

/* ✅ Delete securely */
$stmt = mysqli_prepare($conn, "DELETE FROM tests_assignments WHERE id=? AND student_id=?");
if (!$stmt) {
    header("Location: tests_full.php?error=" . urlencode("Database error."));
    exit();
}

mysqli_stmt_bind_param($stmt, "ii", $id, $student_id);
mysqli_stmt_execute($stmt);

/* ✅ Confirm delete happened */
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected === 1) {
    header("Location: tests_full.php?success=deleted");
    exit();
}

/* If record didn't exist or wasn't owned by the user */
header("Location: tests_full.php?error=" . urlencode("Record not found or already deleted."));
exit();

