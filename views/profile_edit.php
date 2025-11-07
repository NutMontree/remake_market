<?php
/**
 * File: views/profile_edit.php
 * Description: หน้าฟอร์มสำหรับแก้ไขข้อมูลส่วนตัว, เปลี่ยนรหัสผ่าน, และอัปโหลดรูปภาพโปรไฟล์
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = "http://localhost/remake_market/";
$current_page = 'profile';

// Redirect หากไม่ได้เข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'views/login.php');
    exit();
}

// รวม Header และดึงข้อมูลโปรไฟล์ปัจจุบัน (นำ Logic การดึงข้อมูลมาจาก profile.php)
include '../includes/header.php';
include '../config/db_connect.php';

$user_id = $_SESSION['user_id'];
$user_data = null;

if ($conn->connect_error) {
    // จัดการข้อผิดพลาดการเชื่อมต่อ DB
} else {
    // ดึงคอลัมน์ profile_image มาใช้ในการแสดงผล
    $sql = "SELECT username, email, profile_image FROM users WHERE user_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows == 1) {
            $user_data = $result->fetch_assoc();
        }
        $stmt->close();
    }
    $conn->close();
}

$current_username = htmlspecialchars($user_data['username'] ?? '');
$current_email = htmlspecialchars($user_data['email'] ?? '');
$profile_image_filename = $user_data['profile_image'] ?? null;

// กำหนดพาธรูปภาพ: หากมีชื่อไฟล์ ให้ใช้รูปนั้น, ถ้าไม่มี ให้ใช้รูปเริ่มต้น
$profile_image_src = !empty($profile_image_filename)
    ? $base_url . 'assets/images/profiles/' . htmlspecialchars($profile_image_filename)
    : $base_url . 'assets/images/placeholder_profile.png';


// จัดการ Alert Message
$alert_message = $_SESSION['alert_message'] ?? null;
$alert_type = $_SESSION['alert_type'] ?? 'info';
if ($alert_message) {
    unset($_SESSION['alert_message']);
    unset($_SESSION['alert_type']);
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <h2 class="text-center mb-4 fw-bold text-success"><i class="bi bi-gear-fill me-2"></i> จัดการโปรไฟล์</h2>

            <?php if ($alert_message): ?>
                <div class="alert alert-<?= htmlspecialchars($alert_type) ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($alert_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card shadow border-0 h-100">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">แก้ไขโปรไฟล์และรูปภาพ</h5>
                        </div>
                        <div class="card-body">
                            <form action="<?= $base_url ?>controllers/UserController.php" method="POST"
                                enctype="multipart/form-data">
                                <input type="hidden" name="action" value="update_profile">

                                <div class="text-center mb-4">
                                    <img src="<?= $profile_image_src ?>" alt="Current Profile Image"
                                        class="rounded-circle shadow-sm mb-2"
                                        style="width: 100px; height: 100px; object-fit: cover;">
                                    <p class="small text-muted mb-1">รูปภาพปัจจุบัน</p>
                                </div>

                                <div class="mb-3">
                                    <label for="profile_image" class="form-label">เลือกรูปภาพโปรไฟล์ใหม่ (JPEG/PNG,
                                        สูงสุด 2MB)</label>
                                    <input type="file" class="form-control" id="profile_image" name="profile_image"
                                        accept="image/jpeg, image/png">
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <label for="username" class="form-label">ชื่อผู้ใช้ (Username)</label>
                                    <input type="text" class="form-control" id="username" name="username"
                                        value="<?= $current_username ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">อีเมล (Email)</label>
                                    <input type="email" class="form-control" id="email" name="email"
                                        value="<?= $current_email ?>" required>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 fw-bold mt-3">
                                    <i class="bi bi-save-fill me-2"></i> บันทึกการเปลี่ยนแปลง
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 mb-4">
                    <div class="card shadow border-0 h-100">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0">เปลี่ยนรหัสผ่าน</h5>
                        </div>
                        <div class="card-body">
                            <form action="<?= $base_url ?>controllers/UserController.php" method="POST">
                                <input type="hidden" name="action" value="change_password">

                                <div class="mb-3">
                                    <label for="current_password" class="form-label">รหัสผ่านปัจจุบัน</label>
                                    <input type="password" class="form-control" id="current_password"
                                        name="current_password" required>
                                </div>

                                <div class="mb-3">
                                    <label for="new_password" class="form-label">รหัสผ่านใหม่</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password"
                                        required minlength="6">
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">ยืนยันรหัสผ่านใหม่</label>
                                    <input type="password" class="form-control" id="confirm_password"
                                        name="confirm_password" required minlength="6">
                                </div>

                                <button type="submit" class="btn btn-danger w-100 fw-bold mt-3">
                                    <i class="bi bi-key-fill me-2"></i> ยืนยันการเปลี่ยนรหัสผ่าน
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="<?= $base_url ?>views/profile.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> กลับไปหน้าโปรไฟล์
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>