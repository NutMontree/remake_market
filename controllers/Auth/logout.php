<?php
// ไฟล์: controllers/Auth/logout.php

// 1. ตรวจสอบและเริ่ม Session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$base_url = "http://localhost/remake_market/";

// 2. ล้างข้อมูล Session ทั้งหมด
$_SESSION = array();

// 3. ทำลาย Session File และ Cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}
session_destroy();

// 4. ตั้งค่าข้อความแจ้งเตือน
$_SESSION['success'] = "คุณได้ออกจากระบบเรียบร้อยแล้ว 👋";

// 5. เปลี่ยนเส้นทางไปยังหน้าหลัก
header("Location: {$base_url}index.php");
exit;

// ไม่มีแท็กปิด ?>