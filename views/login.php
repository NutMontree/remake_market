<?php
/**
 * File: login.php
 * Path: views/login.php
 * Description: หน้าเข้าสู่ระบบ (Login) สำหรับ Remake Market
 */

// 1. รวม Header และตรวจสอบ Path
// Path เปลี่ยนจาก '../../includes/header.php' เป็น '../includes/header.php' 
// เนื่องจาก views/login.php อยู่ในโฟลเดอร์ views/
include '../includes/header.php';

// 2. ตรวจสอบสถานะการ Login (Redirect ถ้า Login แล้ว)
// $base_url มาจาก header.php
if (isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// 3. ดึงข้อความแจ้งเตือนและล้าง Session
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6 col-xl-5">
            <div class="card shadow-lg border-0 rounded-3 login-card">

                <div class="card shadow-lg border-0 rounded-3 login-card">

                    <div class="card-header text-white text-center py-4 rounded-top-3"
                        style="background: linear-gradient(135deg, #198754, #28a745);">
                        <h2 class="h3 mb-1">♻️ Remake Market</h2>
                        <p class="mb-0">เข้าสู่ระบบเพื่อจัดการการอัพไซเคิลของคุณ</p>
                    </div>

                    <div class="card-body p-4 p-md-5">

                        <?php if ($error_message): ?>
                            <div class="alert alert-danger mb-4 rounded-3"><?= htmlspecialchars($error_message) ?></div>
                        <?php endif; ?>
                        <?php if ($success_message): ?>
                            <div class="alert alert-success mb-4 rounded-3"><?= htmlspecialchars($success_message) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="<?= $base_url ?>controllers/AuthController.php?action=login">

                            <div class="mb-4">
                                <label for="username_or_email" class="form-label">ชื่อผู้ใช้งาน หรือ อีเมล</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input class="form-control" id="username_or_email" name="username_or_email"
                                        type="text" placeholder="Username หรือ Email" required autofocus>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">รหัสผ่าน</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input class="form-control" id="password" name="password" type="password"
                                        placeholder="รหัสผ่าน" required>
                                </div>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button class="btn btn-success btn-lg" type="submit">
                                    <i class="bi bi-box-arrow-in-right me-2"></i> เข้าสู่ระบบ
                                </button>
                            </div>
                        </form>

                        <hr class="my-4">

                        <div class="text-center">
                            ยังไม่มีบัญชี? <a href="<?= $base_url ?>views/register.php"
                                class="text-success fw-bold">สมัครสมาชิกใหม่ที่นี่</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    // 4. รวม Footer
// Path เปลี่ยนจาก '../../includes/footer.php' เป็น '../includes/footer.php' 
    include '../includes/footer.php';
    ?>