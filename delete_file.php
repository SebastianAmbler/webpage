<?php
session_start();
include "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$file_id = $_GET["id"] ?? null;

if (!$file_id) {
    header("Location: files.php");
    exit;
}

// ตรวจสอบว่าเป็นไฟล์ของผู้ใช้คนนี้จริง
$query = "SELECT files_name FROM tbl_files WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $file_id, $user_id);
mysqli_stmt_execute($stmt);
$file = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$file) {
    die("ไม่พบไฟล์ หรือไม่มีสิทธิ์ลบ");
}

// ลบไฟล์จริง
$filepath = "files/" . $file["files_name"];
if (file_exists($filepath)) {
    unlink($filepath);
}

// ลบข้อมูลในฐานข้อมูล
$delete_query = "DELETE FROM tbl_files WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($stmt, "ii", $file_id, $user_id);
mysqli_stmt_execute($stmt);

header("Location: files.php?msg=deleted");
exit;
?>