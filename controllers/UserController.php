<?php
/**
 * File: controllers/UserController.php
 * Description: จัดการ Logic การอัปเดตข้อมูลผู้ใช้และรูปโปรไฟล์
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../config/db_connect.php'; // เชื่อมต่อฐานข้อมูล
$base_url = "http://localhost/remake_market/";

// ตรวจสอบว่ามีการส่ง action และ user_id อยู่ใน session หรือไม่
if (!isset($_POST['action']) || !isset($_SESSION['user_id'])) {
    $_SESSION['alert_message'] = "⚠️ การเข้าถึงไม่ได้รับอนุญาตหรือไม่ได้เข้าสู่ระบบ";
    $_SESSION['alert_type'] = 'danger';
    header('Location: ' . $base_url . 'views/login.php');
    exit();
}

$action = $_POST['action'];
$user_id = $_SESSION['user_id'];
$redirect_to = $base_url . 'views/profile_edit.php'; // หน้า Redirect หลัก

// --- Logic การอัปเดตโปรไฟล์และรูปภาพ (action=update_profile) ---
if ($action === 'update_profile') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // ตรวจสอบข้อมูลเบื้องต้น
    if (empty($username) || empty($email)) {
        $_SESSION['alert_message'] = "❌ กรุณากรอกชื่อผู้ใช้และอีเมลให้ครบถ้วน";
        $_SESSION['alert_type'] = 'warning';
        header('Location: ' . $redirect_to);
        exit();
    }

    $new_profile_image_name = null;
    $has_new_image = false;

    // 🔑 ส่วนที่ 1: จัดการการอัปโหลดไฟล์รูปภาพใหม่
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_image'];
        $file_name = $file['name'];
        $file_tmp_name = $file['tmp_name'];
        $file_size = $file['size'];
        $file_error = $file['error'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        $allowed_extensions = ['jpg', 'jpeg', 'png'];

        if (!in_array($file_ext, $allowed_extensions)) {
            $_SESSION['alert_message'] = "❌ อนุญาตเฉพาะไฟล์ JPG, JPEG, และ PNG เท่านั้น";
            $_SESSION['alert_type'] = 'warning';
            header('Location: ' . $redirect_to);
            exit();
        }

        if ($file_size > 2000000) { // 2MB
            $_SESSION['alert_message'] = "❌ ขนาดไฟล์ต้องไม่เกิน 2MB";
            $_SESSION['alert_type'] = 'warning';
            header('Location: ' . $redirect_to);
            exit();
        }

        // สร้างชื่อไฟล์ใหม่ที่ไม่ซ้ำกัน: user_id_timestamp.ext
        $new_file_name = $user_id . '_' . time() . '.' . $file_ext;
        $file_destination = '../assets/images/profiles/' . $new_file_name;

        // ย้ายไฟล์ไปยังโฟลเดอร์ปลายทาง
        if (move_uploaded_file($file_tmp_name, $file_destination)) {
            $new_profile_image_name = $new_file_name;
            $has_new_image = true;
        } else {
            $_SESSION['alert_message'] = "❌ เกิดข้อผิดพลาดในการอัปโหลดไฟล์";
            $_SESSION['alert_type'] = 'danger';
            header('Location: ' . $redirect_to);
            exit();
        }
    }

    // 🔑 ส่วนที่ 2: อัปเดตข้อมูลในฐานข้อมูล
    try {
        if ($conn->connect_error) {
            throw new Exception("Database connection failed: " . $conn->connect_error);
        }

        // 2.1 ดึงชื่อไฟล์รูปเก่า (ถ้ามี) ก่อนอัปเดต เพื่อเตรียมลบไฟล์เก่า
        $old_image_sql = "SELECT profile_image FROM users WHERE user_id = ?";
        $old_image_stmt = $conn->prepare($old_image_sql);
        $old_image_stmt->bind_param("i", $user_id);
        $old_image_stmt->execute();
        $old_image_result = $old_image_stmt->get_result();
        $old_image_data = $old_image_result->fetch_assoc();
        $old_image_name = $old_image_data['profile_image'];
        $old_image_stmt->close();

        // 2.2 สร้าง Query สำหรับอัปเดต (Username, Email และ Profile Image ถ้ามี)
        if ($has_new_image) {
            $update_sql = "UPDATE users SET username = ?, email = ?, profile_image = ? WHERE user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssi", $username, $email, $new_profile_image_name, $user_id);
        } else {
            // อัปเดตเฉพาะ Username และ Email
            $update_sql = "UPDATE users SET username = ?, email = ? WHERE user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssi", $username, $email, $user_id);
        }

        if ($update_stmt->execute()) {

            // 🔑 ส่วนที่ 3: จัดการไฟล์เก่าและ Session
            if ($has_new_image && !empty($old_image_name)) {
                $old_file_path = '../assets/images/profiles/' . $old_image_name;
                // ตรวจสอบว่าไฟล์เก่าไม่ใช่รูปสำรองและมีอยู่จริงก่อนลบ
                if ($old_image_name !== 'placeholder_profile.png' && file_exists($old_file_path)) {
                    unlink($old_file_path); // ลบไฟล์เก่า
                }
            }

            // อัปเดต Session ให้มีข้อมูลล่าสุด (สำคัญสำหรับการแสดงผลบน Header)
            $_SESSION['username'] = $username;
            if ($has_new_image) {
                $_SESSION['profile_image'] = $new_profile_image_name;
            }

            $_SESSION['alert_message'] = "✅ ข้อมูลโปรไฟล์ถูกอัปเดตสำเร็จแล้ว!";
            $_SESSION['alert_type'] = 'success';

        } else {
            $_SESSION['alert_message'] = "❌ เกิดข้อผิดพลาดในการอัปเดตฐานข้อมูล: " . $update_stmt->error;
            $_SESSION['alert_type'] = 'danger';
        }
        $update_stmt->close();
        $conn->close();

    } catch (Exception $e) {
        $_SESSION['alert_message'] = "❌ เกิดข้อผิดพลาดทางเทคนิค: " . $e->getMessage();
        $_SESSION['alert_type'] = 'danger';
    }

    header('Location: ' . $redirect_to);
    exit();
}

// --- Logic การเปลี่ยนรหัสผ่าน (action=change_password) ---
if ($action === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['alert_message'] = "❌ กรุณากรอกรหัสผ่านทุกช่อง";
        $_SESSION['alert_type'] = 'warning';
        header('Location: ' . $redirect_to);
        exit();
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['alert_message'] = "❌ รหัสผ่านใหม่และการยืนยันไม่ตรงกัน";
        $_SESSION['alert_type'] = 'warning';
        header('Location: ' . $redirect_to);
        exit();
    }

    if (strlen($new_password) < 6) {
        $_SESSION['alert_message'] = "❌ รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร";
        $_SESSION['alert_type'] = 'warning';
        header('Location: ' . $redirect_to);
        exit();
    }

    // 1. ดึงรหัสผ่านที่เข้ารหัสจากฐานข้อมูล
    $sql_check = "SELECT password FROM users WHERE user_id = ?";
    if ($stmt_check = $conn->prepare($sql_check)) {
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check && $result_check->num_rows == 1) {
            $user = $result_check->fetch_assoc();

            // 2. ตรวจสอบรหัสผ่านปัจจุบัน
            if (password_verify($current_password, $user['password'])) {

                // 3. เข้ารหัสรหัสผ่านใหม่และอัปเดต
                $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql_update = "UPDATE users SET password = ? WHERE user_id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("si", $hashed_new_password, $user_id);

                if ($stmt_update->execute()) {
                    $_SESSION['alert_message'] = "✅ รหัสผ่านถูกเปลี่ยนสำเร็จแล้ว";
                    $_SESSION['alert_type'] = 'success';
                } else {
                    $_SESSION['alert_message'] = "❌ เกิดข้อผิดพลาดในการอัปเดตรหัสผ่าน: " . $stmt_update->error;
                    $_SESSION['alert_type'] = 'danger';
                }
                $stmt_update->close();

            } else {
                $_SESSION['alert_message'] = "❌ รหัสผ่านปัจจุบันไม่ถูกต้อง";
                $_SESSION['alert_type'] = 'danger';
            }
        } else {
            $_SESSION['alert_message'] = "❌ ไม่พบข้อมูลผู้ใช้";
            $_SESSION['alert_type'] = 'danger';
        }
        $stmt_check->close();
    }
    $conn->close();

    header('Location: ' . $redirect_to);
    exit();
}

// ถ้าไม่มี action ที่ถูกต้อง
header('Location: ' . $redirect_to);
exit();
?>