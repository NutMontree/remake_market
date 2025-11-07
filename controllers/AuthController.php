<?php
/**
 * File: AuthController.php
 * Description: จัดการระบบ Authentication (Register, Login, Logout)
 * FIX: แก้ไขชื่อตารางจาก 'User' เป็น 'users' และปรับปรุงการตรวจสอบรหัสผ่าน
 */

// เริ่มต้น Session เพื่อใช้ในการเก็บสถานะ Login และข้อความแจ้งเตือน
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// รวมไฟล์เชื่อมต่อฐานข้อมูล (ใช้ require_once เพื่อความเสถียร)
require_once '../config/db_connect.php';

// กำหนด Role ID และ URL ฐาน
if (!defined('ROLE_ADMIN')) {
    define('ROLE_ADMIN', 1);
    define('ROLE_MAKER', 2);
    define('ROLE_CUSTOMER', 3);
}

$base_url = "http://localhost/remake_market/";

$action = $_POST['action'] ?? $_GET['action'] ?? ''; // รับ action จากทั้ง GET และ POST

// ตรวจสอบว่ามีการเชื่อมต่อฐานข้อมูลหรือไม่
if (!$conn || $conn->connect_error) {
    $_SESSION['error'] = "ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาติดต่อผู้ดูแลระบบ";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// ------------------------------------------------------------------
// 1. REGISTRATION LOGIC: สมัครสมาชิก (Action: register)
// ------------------------------------------------------------------
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $role_id = $_POST['role_id'] ?? ROLE_CUSTOMER;

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Server-side Validation
    if (empty($username) || empty($email) || empty($password) || $password !== $confirm_password || strlen($password) < 6) {
        $_SESSION['error'] = "ข้อมูลไม่ถูกต้อง กรุณาตรวจสอบชื่อผู้ใช้งาน อีเมล หรือรหัสผ่าน (ต้อง 6 ตัวอักษรขึ้นไป)";
        $conn->close();
        header('Location: ' . $base_url . 'views/register.php');
        exit();
    }

    // A. ตรวจสอบความซ้ำซ้อนของ Username/Email (FIXED: User -> users)
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");

    if (!$stmt) {
        $_SESSION['error'] = "เกิดข้อผิดพลาดร้ายแรง (SQL Prepare Error): ตาราง users อาจไม่มีอยู่";
        $conn->close();
        header('Location: ' . $base_url . 'views/register.php');
        exit();
    }

    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $_SESSION['error'] = "ชื่อผู้ใช้งานหรืออีเมลนี้ถูกใช้แล้ว";
        $stmt->close();
        $conn->close();
        header('Location: ' . $base_url . 'views/register.php');
        exit();
    }
    $stmt->close();

    // B. เข้ารหัสรหัสผ่าน (ใช้ password_hash ที่ปลอดภัย)
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $role_id_var = (int) $role_id;

    // D. บันทึกข้อมูลลงฐานข้อมูล (FIXED: User -> users)
    // ใช้คอลัมน์ 'password' ในตาราง users
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role_id) VALUES (?, ?, ?, ?)");

    if (!$stmt) {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการเตรียม SQL: ตาราง users มีปัญหา";
        $conn->close();
        header('Location: ' . $base_url . 'views/register.php');
        exit();
    }

    $stmt->bind_param("sssi", $username, $email, $password_hash, $role_id_var);

    if ($stmt->execute()) {
        $_SESSION['success'] = "สมัครสมาชิกสำเร็จ! คุณสามารถเข้าสู่ระบบได้ทันที";

        // Login อัตโนมัติหลังสมัคร
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['username'] = $username;
        $_SESSION['role_id'] = $role_id_var;

        $stmt->close();
        $conn->close();
        header('Location: ' . $base_url . 'index.php');
        exit();
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการลงทะเบียน: " . $stmt->error;
        $stmt->close();
        $conn->close();
        header('Location: ' . $base_url . 'views/register.php');
        exit();
    }
}

// ------------------------------------------------------------------
// 2. LOGIN LOGIC: เข้าสู่ระบบ (Action: login)
// ------------------------------------------------------------------
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = trim($_POST['username_or_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
        $_SESSION['error'] = "กรุณากรอกชื่อผู้ใช้งาน/อีเมลและรหัสผ่าน";
        $conn->close();
        header('Location: ' . $base_url . 'views/login.php');
        exit();
    }

    // ดึงข้อมูลผู้ใช้จาก username หรือ email (FIXED: User -> users)
    $stmt = $conn->prepare("SELECT user_id, username, password, role_id FROM users WHERE username = ? OR email = ?");

    if (!$stmt) {
        $_SESSION['error'] = "เกิดข้อผิดพลาดร้ายแรง (SQL Prepare Error): ตาราง users อาจไม่มีอยู่";
        $conn->close();
        header('Location: ' . $base_url . 'views/login.php');
        exit();
    }

    $stmt->bind_param("ss", $username_or_email, $username_or_email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        $is_valid = false;

        // 1. ตรวจสอบแบบ password_verify (สำหรับบัญชีที่ลงทะเบียนใหม่)
        if (password_verify($password, $user['password'])) {
            $is_valid = true;
        }

        // 2. ถ้าไม่ถูกต้อง ให้ลองตรวจสอบแบบ MD5 (สำหรับบัญชี Admin ที่ใส่ไว้ตอนแรก)
        if (!$is_valid && $user['password'] === MD5($password)) {
            $is_valid = true;
        }

        if ($is_valid) {
            // Login สำเร็จ: ตั้งค่า Session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_id'] = $user['role_id'];

            $_SESSION['success'] = "เข้าสู่ระบบสำเร็จ";
            $stmt->close();
            $conn->close();

            // พาไป Admin Dashboard ถ้าเป็น Admin
            if ($user['role_id'] == ROLE_ADMIN) {
                header('Location: ' . $base_url . 'views/admin/dashboard.php');
            } else {
                header('Location: ' . $base_url . 'index.php');
            }
            exit();
        }
    }

    // Login ไม่สำเร็จ
    $_SESSION['error'] = "ชื่อผู้ใช้งาน/อีเมล หรือรหัสผ่านไม่ถูกต้อง";
    if (isset($stmt))
        $stmt->close();
    $conn->close();
    header('Location: ' . $base_url . 'views/login.php');
    exit();
}

// ------------------------------------------------------------------
// 3. LOGOUT LOGIC: ออกจากระบบ (Action: logout)
// ------------------------------------------------------------------
if ($action === 'logout') {
    $_SESSION = array();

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

    header('Location: ' . $base_url . 'index.php');
    exit();
}

// ปิดการเชื่อมต่อฐานข้อมูลในกรณีที่ไม่มี action ใดๆ ถูกเรียกใช้
if (isset($conn) && $conn) {
    $conn->close();
}
?>