<?php
session_start();
include "lecturer_auth.php";
include "../config/db.php";


function goBack($msg, $type='error'){
    if($type === 'success') $_SESSION['notif_success'] = $msg;
    else $_SESSION['notif_error'] = $msg;


    header("Location: notification_add.php");
    exit();
}


$lecturer_db_id = (int)($_SESSION['lecturer_db_id'] ?? 0);


$level       = trim($_POST['level'] ?? '');
$department  = trim($_POST['department'] ?? '');
$message     = trim($_POST['message'] ?? '');
$urgency     = trim($_POST['urgency'] ?? 'Normal');
$expiry_days = (int)($_POST['expiry_days'] ?? 3);
$link        = trim($_POST['link'] ?? '');




// ✅ basic validation
if($lecturer_db_id <= 0) {
    goBack("Lecturer session missing. Please login again.");
}


if($level === '' || $department === '' || $message === '') {
    goBack("Please fill all required fields.");
}




// ✅ enforce ND/HND department rules (safer version)


if(in_array($level, ['ND I','ND II'], true)){
    if($department !== 'Computer Science'){
        goBack("For ND levels, department must be Computer Science.");
    }
}


if(in_array($level, ['HND I','HND II'], true)){
    if(!in_array($department, ['SWD','NCC'], true)){
        goBack("For HND levels, department must be SWD or NCC.");
    }
}




// ✅ expiry days clamp 1..7


if($expiry_days < 1) $expiry_days = 1;
if($expiry_days > 7) $expiry_days = 7;


$expires_at = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));




// ✅ normalize + validate link (optional)


if($link !== ''){


    // block dangerous schemes
    if(preg_match('/^\s*(javascript:|data:)/i', $link)) {
        $link = '';
    } else {


        // add https:// if user typed www...
        if(!preg_match('/^https?:\/\//i', $link)){
            $link = "https://" . $link;
        }


        // basic URL validation
        $u = parse_url($link);


        if(!$u || empty($u['host'])){
            $link = '';
        }
    }
}




// ✅ message_type exists in DB but student does not use it


$message_type = 'Hidden';




// ✅ insert


$sql = "INSERT INTO notifications
        (lecturer_id, department, level, message_type, message, urgency, expires_at, link, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";


$stmt = mysqli_prepare($conn, $sql);


if(!$stmt){
    goBack("Database error: prepare failed.");
}


mysqli_stmt_bind_param(
    $stmt,
    "isssssss",
    $lecturer_db_id,
    $department,
    $level,
    $message_type,
    $message,
    $urgency,
    $expires_at,
    $link
);


if(mysqli_stmt_execute($stmt)){


    mysqli_stmt_close($stmt);
    goBack("Notification posted successfully.", "success");


}else{


    mysqli_stmt_close($stmt);


    goBack("Failed to post notification. Check DB columns and try again.");
}