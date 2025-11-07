<?php
// ไฟล์: controllers/CartController.php
// จัดการ Logic เกี่ยวกับตะกร้าสินค้า (ใช้ Session)

// ตรวจสอบและเริ่มต้น Session ถ้ายังไม่ได้เริ่ม
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// รวมไฟล์เชื่อมต่อฐานข้อมูล
require_once '../config/db_connect.php';

// กำหนด Base URL (สำคัญมากสำหรับการเปลี่ยนเส้นทาง)
$base_url = "http://localhost/remake_market/";

// ดึง Action ที่ส่งมาจาก Form หรือ URL
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ตรวจสอบการเชื่อมต่อฐานข้อมูล
if (!$conn || $conn->connect_error) {
    $_SESSION['error'] = "ไม่สามารถเชื่อมต่อฐานข้อมูลได้";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// ------------------------------------------------------------------
// 1. ADD TO CART LOGIC (Action: add)
// ------------------------------------------------------------------
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 1);

    if ($product_id <= 0 || $quantity <= 0) {
        $_SESSION['error'] = "ข้อมูลสินค้าไม่ถูกต้อง";
        header('Location: ' . $base_url . 'index.php');
        exit();
    }

    // ดึงข้อมูลสินค้าจากฐานข้อมูล
    $stmt = $conn->prepare("SELECT product_id, name, price, product_image FROM products WHERE product_id = ? AND is_upcycled = 1");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $product = $result->fetch_assoc();

        // 🚨 ตรวจสอบ: ตรวจสอบให้แน่ใจว่า $_SESSION['cart'] ถูกตั้งค่าเป็น Array เสมอ
        $_SESSION['cart'] = $_SESSION['cart'] ?? [];

        // เตรียมข้อมูลสินค้าสำหรับ Session
        $cart_item = [
            'product_id' => $product['product_id'],
            'name' => $product['name'],
            'price' => (float) $product['price'],
            'quantity' => $quantity,
            'image_url' => $product['product_image']
        ];

        if (array_key_exists($product_id, $_SESSION['cart'])) {
            // อัปเดตปริมาณถ้ามีสินค้านี้อยู่แล้ว
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
        } else {
            // เพิ่มสินค้าใหม่
            $_SESSION['cart'][$product_id] = $cart_item;
        }

        $_SESSION['success'] = "เพิ่ม " . htmlspecialchars($product['name']) . " ลงในตะกร้าแล้ว!";
        // เปลี่ยนเส้นทางกลับไปหน้าตะกร้า
        header('Location: ' . $base_url . 'views/cart.php');
        exit();

    } else {
        $_SESSION['error'] = "ไม่พบสินค้า Upcycled ที่ต้องการเพิ่ม";
        header('Location: ' . $base_url . 'index.php');
        exit();
    }
}

// ------------------------------------------------------------------
// 2. REMOVE FROM CART LOGIC (Action: remove)
// ------------------------------------------------------------------
if ($action === 'remove' && isset($_GET['product_id'])) {
    $product_id = (int) ($_GET['product_id'] ?? 0);

    if (isset($_SESSION['cart']) && array_key_exists($product_id, $_SESSION['cart'])) {
        $product_name = $_SESSION['cart'][$product_id]['name'];
        unset($_SESSION['cart'][$product_id]);
        $_SESSION['success'] = "นำ " . htmlspecialchars($product_name) . " ออกจากตะกร้าแล้ว";
    }

    header('Location: ' . $base_url . 'views/cart.php');
    exit();
}

$conn->close();

// หากไม่มี action ที่ตรงกัน ให้ส่งกลับหน้าหลัก
header('Location: ' . $base_url . 'index.php');
exit();
// **สำคัญ:** ไม่มีแท็กปิด PHP ( ?>