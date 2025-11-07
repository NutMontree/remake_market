<?php
/**
 * File: views/profile.php
 * Description: หน้าแสดงข้อมูลโปรไฟล์ส่วนตัวของผู้ใช้งานที่เข้าสู่ระบบ
 */

// 1. ตรวจสอบสถานะและรวมไฟล์พื้นฐาน
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = "http://localhost/remake_market/";

include '../includes/header.php';
include '../config/db_connect.php';
require_once('../config/roles.php'); // ต้องมีไฟล์ roles.php เพื่อแปลง role_id เป็นชื่อบทบาท

// 2. ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    $_SESSION['alert_message'] = "กรุณาเข้าสู่ระบบเพื่อดูหน้าโปรไฟล์";
    $_SESSION['alert_type'] = "warning";
    header('Location: ' . $base_url . 'views/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_data = null;
$db_connected = true;

// 3. ดึงข้อมูลผู้ใช้
if ($conn->connect_error) {
    $db_connected = false;
}

if ($db_connected) {
    // ดึงข้อมูลผู้ใช้จากตาราง users (เพิ่ม profile_image)
    $sql = "SELECT user_id, username, email, role_id, created_at, profile_image FROM users WHERE user_id = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows == 1) {
            $user_data = $result->fetch_assoc();
        }
        $stmt->close();
    } else {
        error_log("SQL Prepare Error: " . $conn->error);
    }
    $conn->close();
}

// 4. เตรียมข้อมูลสำหรับแสดงผล (ส่วนที่แก้ไข/เพิ่ม)
$username = htmlspecialchars($user_data['username'] ?? 'N/A');
$email = htmlspecialchars($user_data['email'] ?? 'N/A');
$role_id = $user_data['role_id'] ?? 0;

// *** Logic การกำหนดรูปภาพโปรไฟล์ ***
$profile_image_filename = $user_data['profile_image'] ?? null;
// กำหนดพาธรูปภาพ: หากมีชื่อไฟล์ ให้ใช้รูปนั้น, ถ้าไม่มี ให้ใช้รูปเริ่มต้น (placeholder)
$profile_image_src = !empty($profile_image_filename)
    ? $base_url . 'assets/images/profiles/' . htmlspecialchars($profile_image_filename)
    : $base_url . 'assets/images/placeholder_profile.png';
// **********************************

// แปลง role_id เป็นชื่อบทบาทที่อ่านได้
$role_name = "ไม่ระบุบทบาท";
$role_badge_class = "secondary";
if ($role_id == ROLE_CUSTOMER) {
    $role_name = "Customer (ลูกค้า)";
    $role_badge_class = "primary";
} elseif ($role_id == ROLE_MAKER) {
    $role_name = "Maker (ผู้ผลิต)";
    $role_badge_class = "warning text-dark";
}

$created_at = $user_data['created_at'] ? date('d/m/Y H:i', strtotime($user_data['created_at'])) : 'ไม่ระบุ';

// จัดการข้อความแจ้งเตือน (Alerts)
$alert_message = $_SESSION['alert_message'] ?? null;
$alert_type = $_SESSION['alert_type'] ?? 'info';
if ($alert_message) {
    unset($_SESSION['alert_message']);
    unset($_SESSION['alert_type']);
}

?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-success text-white text-center py-3">
                    <h4 class="mb-0 fw-bold"><i class="bi bi-person-circle me-2"></i> ข้อมูลโปรไฟล์ส่วนตัว</h4>
                </div>
                <div class="card-body p-4">

                    <?php if ($alert_message): ?>
                        <div class="alert alert-<?= htmlspecialchars($alert_type) ?> alert-dismissible fade show"
                            role="alert">
                            <?= htmlspecialchars($alert_message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!$user_data): ?>
                        <div class="alert alert-danger text-center">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> ไม่พบข้อมูลผู้ใช้งานนี้
                        </div>
                    <?php else: ?>

                        <div class="text-center mb-4">
                            <img src="<?= $profile_image_src ?>" alt="<?= $username ?> Profile"
                                class="rounded-circle shadow-sm mb-3 border border-4 border-success"
                                style="width: 120px; height: 120px; object-fit: cover;">
                            <h2 class="mt-3 fw-bolder text-dark"><?= $username ?></h2>
                            <span class="badge bg-<?= $role_badge_class ?> fs-6 p-2 rounded-pill">
                                <?= $role_name ?>
                            </span>
                        </div>

                        <ul class="list-group list-group-flush mb-4">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="fw-bold"><i class="bi bi-envelope-fill me-2 text-primary"></i> อีเมล:</span>
                                <span><?= $email ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="fw-bold"><i class="bi bi-person-badge-fill me-2 text-info"></i> User ID:</span>
                                <span><?= $user_id ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="fw-bold"><i class="bi bi-calendar-check-fill me-2 text-secondary"></i>
                                    เป็นสมาชิกตั้งแต่:</span>
                                <span><?= $created_at ?></span>
                            </li>
                        </ul>

                        <div class="d-grid gap-2">
                            <?php if ($role_id == ROLE_MAKER): ?>
                                <a href="<?= $base_url ?>views/maker_dashboard/manage_products.php"
                                    class="btn btn-warning btn-lg fw-bold">
                                    <i class="bi bi-shop me-2"></i> ไปที่ Maker Dashboard
                                </a>
                                <hr>
                            <?php endif; ?>

                            <a href="<?= $base_url ?>views/profile_edit.php" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-pencil-square me-2"></i> แก้ไขข้อมูลส่วนตัว
                            </a>

                            <a href="<?= $base_url ?>views/profile_edit.php" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-key-fill me-2"></i> เปลี่ยนรหัสผ่าน
                            </a>
                        </div>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>