<?php
session_start();
include "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$image_id = $_GET["id"] ?? null;

if (!$image_id) {
    header("Location: upload.php");
    exit;
}

// ตรวจสอบว่าเป็นรูปของผู้ใช้คนนี้จริง
$query = "SELECT image_name FROM tbl_upload WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $image_id, $user_id);
mysqli_stmt_execute($stmt);
$image = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$image) {
    die("ไม่พบรูปภาพ หรือไม่มีสิทธิ์ลบ");
}

// ลบไฟล์จริง
$filepath = "uploads/" . $image["image_name"];
if (file_exists($filepath)) {
    unlink($filepath);
}

// ลบข้อมูลในฐานข้อมูล
$delete_query = "DELETE FROM tbl_upload WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($stmt, "ii", $image_id, $user_id);
mysqli_stmt_execute($stmt);

header("Location: upload.php?msg=deleted");
exit;
?>