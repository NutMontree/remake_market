<?php
/**
 * File: register.php
 * Path: views/register.php
 * Description: หน้าสำหรับสมัครสมาชิก (Registration)
 */

// รวม Header และเริ่มต้น Session
include '../includes/header.php';

// หากผู้ใช้ Login อยู่แล้ว ให้เปลี่ยนเส้นทางไปยังหน้าหลัก
if (isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// ดึงข้อความแจ้งเตือนสถานะการ Register และล้าง Session
$error_message = $_SESSION['error'] ?? '';
$success_message = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7 col-xl-6">
            <div class="card shadow-lg border-0 rounded-3 registration-card">

                <div class="card-header text-white text-center py-4 rounded-top-3"
                    style="background: linear-gradient(135deg, #198754, #28a745);">
                    <h2 class="h3 mb-1">🌱 สร้างบัญชี Remake Market</h2>
                    <p class="mb-0">เข้าร่วมชุมชนคนรักษ์โลกด้วยการอัพไซเคิล</p>
                </div>

                <div class="card-body p-4 p-md-5">

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger mb-4 rounded-3"><?= htmlspecialchars($error_message) ?></div>
                    <?php endif; ?>
                    <?php if ($success_message): ?>
                        <div class="alert alert-success mb-4 rounded-3"><?= htmlspecialchars($success_message) ?></div>
                    <?php endif; ?>

                    <form id="registrationForm" method="POST"
                        action="<?= $base_url ?>controllers/AuthController.php?action=register" novalidate>

                        <div class="mb-3">
                            <label for="username" class="form-label">ชื่อผู้ใช้งาน (Username)</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input class="form-control" id="username" name="username" type="text"
                                    placeholder="กำหนดชื่อผู้ใช้งาน" required>
                                <div class="invalid-feedback">กรุณาใส่ชื่อผู้ใช้งาน</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">อีเมล</label>
                            <div class="input-group">
                                <span class="input-group-text">@</span>
                                <input class="form-control" id="email" name="email" type="email"
                                    placeholder="name@example.com" required>
                                <div class="invalid-feedback">รูปแบบอีเมลไม่ถูกต้อง</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">รหัสผ่าน</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input class="form-control" id="password" name="password" type="password"
                                    placeholder="รหัสผ่าน" required>
                                <div class="invalid-feedback">รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label">ยืนยันรหัสผ่าน</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-check-lg"></i></span>
                                <input class="form-control" id="confirm_password" name="confirm_password"
                                    type="password" placeholder="ยืนยันรหัสผ่าน" required>
                                <div class="invalid-feedback">รหัสผ่านไม่ตรงกัน</div>
                            </div>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button class="btn btn-success btn-lg" type="submit">
                                <i class="bi bi-person-plus-fill me-2"></i> สมัครสมาชิก
                            </button>
                        </div>
                    </form>

                    <hr class="my-4">

                    <div class="text-center">
                        มีบัญชีอยู่แล้ว? <a href="<?= $base_url ?>views/login.php"
                            class="text-success fw-bold">เข้าสู่ระบบที่นี่</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // ตรวจสอบให้แน่ใจว่า jQuery ถูกโหลดแล้วก่อนถึงส่วนนี้
    $(document).ready(function () {
        $("#registrationForm").submit(function (event) {
            let isValid = true;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            // ฟังก์ชันเพื่อจัดการ class is-invalid
            function validateInput(inputElement, condition) {
                if (condition) {
                    inputElement.addClass("is-invalid").removeClass("is-valid");
                    isValid = false;
                } else {
                    inputElement.removeClass("is-invalid").addClass("is-valid");
                }
            }

            // ตรวจสอบ Username
            validateInput($("#username"), $("#username").val().trim() === "");

            // ตรวจสอบ Email Format
            validateInput($("#email"), !emailRegex.test($("#email").val()));

            // ตรวจสอบ Password Length (>= 6)
            const passwordVal = $("#password").val();
            validateInput($("#password"), passwordVal.length < 6);

            // ตรวจสอบ Password Match
            const confirmPasswordVal = $("#confirm_password").val();
            validateInput($("#confirm_password"), passwordVal !== confirmPasswordVal || confirmPasswordVal.trim() === "");

            if (!isValid) {
                event.preventDefault(); // หยุดการส่งฟอร์มถ้า Validation ไม่ผ่าน
            }
        });
    });
</script>

<?php
// รวม Footer
include '../includes/footer.php';
?>