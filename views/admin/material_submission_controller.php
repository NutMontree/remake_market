<?php
// ไฟล์: controllers/Admin/material_submission_controller.php
// ทำหน้าที่จัดการการอนุมัติ (Approve) และปฏิเสธ (Reject) ข้อเสนอวัสดุเหลือใช้

session_start();
// 💡 ตรวจสอบให้แน่ใจว่า path ถูกต้อง
include '../../config/db_connect.php';
include '../../config/roles.php';

// *** 1. การตั้งค่า Base URL ที่ถูกต้อง (สำคัญมาก) ***
// Base URL ต้องเป็น Root Path ของโครงการเท่านั้น
// ตัวอย่าง: ถ้าโฟลเดอร์โครงการของคุณคือ 'remake_market'
// ⚠️ สำคัญมาก: ต้องแก้ไขบรรทัดนี้ให้ตรงกับ Root URL ของโครงการจริง
$base_url = 'http://localhost/remake_market/'; // <--- ⚠️ แก้ไขตรงนี้ตาม URL จริงของคุณ เช่น 'http://localhost/remake_market/' หรือ '/'

// 2. การตรวจสอบสิทธิ์ (Authorization Check)
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != ROLE_ADMIN) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์ดำเนินการนี้";
    // ใช้ $base_url ในการ Redirect กลับไปหน้า Login
    header("Location: " . $base_url . "views/login.php");
    exit();
}

// 3. ดึงค่าจาก URL
$action = $_GET['action'] ?? '';
$submission_id = $_GET['id'] ?? 0;

if (empty($submission_id) || empty($action)) {
    $_SESSION['error'] = "⚠️ ข้อมูลไม่สมบูรณ์ ไม่สามารถดำเนินการได้";
    // ใช้ $base_url ในการ Redirect กลับไปหน้า Admin
    header("Location: " . $base_url . "views/admin/material_submissions.php");
    exit();
}

// 4. กำหนดสถานะและการแจ้งเตือน
$new_status = '';
$success_message = '';
$error_message = '';

if ($action == 'approve') {
    $new_status = 'Approved';
    // 💡 การเปลี่ยนข้อความแจ้งเตือนให้ชัดเจนขึ้น
    $success_message = "✅ ข้อเสนอวัสดุ ID #{$submission_id} ถูกอนุมัติเรียบร้อยแล้ว! อาจถูกแสดงบนหน้าวัสดุที่ได้รับบริจาค";
    $error_message = "❌ ไม่สามารถอนุมัติข้อเสนอได้";
} elseif ($action == 'reject') {
    $new_status = 'Rejected';
    $success_message = "✅ ข้อเสนอวัสดุ ID #{$submission_id} ถูกปฏิเสธเรียบร้อยแล้ว!";
    $error_message = "❌ ไม่สามารถปฏิเสธข้อเสนอได้";
} else {
    $_SESSION['error'] = "การกระทำไม่ถูกต้อง";
    // ใช้ $base_url ในการ Redirect กลับไปหน้า Admin
    header("Location: " . $base_url . "views/admin/material_submissions.php");
    exit();
}

// 5. อัปเดตสถานะในฐานข้อมูลด้วย Prepared Statement
if ($conn) {
    // 💡 ตรวจสอบ: คอลัมน์ status ต้องมีอยู่ในตาราง material_submissions
    $sql = "UPDATE material_submissions SET status = ? WHERE submission_id = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("si", $new_status, $submission_id);

        if ($stmt->execute()) {
            $_SESSION['success'] = $success_message;
        } else {
            $_SESSION['error'] = $error_message . " (DB Error: " . $stmt->error . ")";

            if (strpos($stmt->error, 'Unknown column') !== false) {
                $_SESSION['error'] .= " **(💡 ตรวจสอบ! ตาราง material_submissions อาจขาดคอลัมน์ 'status')**";
            }
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL: " . $conn->error;
    }
    $conn->close();
} else {
    $_SESSION['error'] = "ไม่สามารถเชื่อมต่อฐานข้อมูลได้";
}

// 6. เปลี่ยนเส้นทางกลับไปที่หน้ารายการ Admin ด้วย Base URL ที่ถูกต้อง
// header("Location: " . $base_url . "views/admin/material_submissions.php");
header("Location: " . $base_url . "views/admin/material_submissions.php");
exit();
?>