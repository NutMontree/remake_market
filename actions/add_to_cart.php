<?php
// ไฟล์: actions/add_to_cart.php

// 1. ตรวจสอบสถานะและเริ่มต้น Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = "http://localhost/remake_market/";
$redirect_to = $base_url . 'views/products.php'; // กำหนดหน้า Redirect เริ่มต้น

// 2. ตรวจสอบวิธีการส่งข้อมูล (ต้องเป็น POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['alert_message'] = "❌ วิธีการส่งข้อมูลไม่ถูกต้อง";
    $_SESSION['alert_type'] = "danger";
    header('Location: ' . $redirect_to);
    exit;
}

// 3. รับและตรวจสอบข้อมูลที่จำเป็น
$product_id = intval($_POST['product_id'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 0);

if ($product_id <= 0 || $quantity <= 0) {
    $_SESSION['alert_message'] = "⚠️ ไม่พบรหัสสินค้า หรือจำนวนสินค้าไม่ถูกต้อง";
    $_SESSION['alert_type'] = "warning";
    // Redirect กลับไปยังหน้ารายละเอียดสินค้าเดิม ถ้าทำได้
    $redirect_to = $base_url . 'views/product.php?id=' . $product_id;
    header('Location: ' . $redirect_to);
    exit;
}

// 4. ดึงข้อมูลสินค้าจากฐานข้อมูลเพื่อตรวจสอบราคา/สต็อก
include '../config/db_connect.php';
// *** (สมมติว่าพาธนี้ถูกต้องสำหรับไฟล์ที่อยู่ใน actions/) ***

$sql = "SELECT product_id, name, price, stock_quantity, product_image FROM products WHERE product_id = ? AND status = 'Active' LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product_data = $result->fetch_assoc();
$stmt->close();
$conn->close();

// 5. ตรวจสอบสินค้าและสต็อก
if (!$product_data) {
    $_SESSION['alert_message'] = "❌ ไม่พบสินค้า หรือสินค้านั้นไม่พร้อมจำหน่าย";
    $_SESSION['alert_type'] = "danger";
    header('Location: ' . $redirect_to);
    exit;
}

$available_stock = intval($product_data['stock_quantity']);

if ($quantity > $available_stock) {
    $_SESSION['alert_message'] = "⚠️ จำนวนสินค้าในสต็อกมีไม่พอ! (เหลือ: {$available_stock} ชิ้น)";
    $_SESSION['alert_type'] = "warning";
    $redirect_to = $base_url . 'views/product.php?id=' . $product_id;
    header('Location: ' . $redirect_to);
    exit;
}

// 6. จัดการ Session ตะกร้าสินค้า
// โครงสร้าง Session: $_SESSION['cart'] = [ product_id => [ 'name' => ..., 'qty' => ..., 'price' => ... ], ... ]
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (array_key_exists($product_id, $_SESSION['cart'])) {
    // ถ้ารายการสินค้ามีอยู่แล้ว ให้อัปเดตจำนวน
    $_SESSION['cart'][$product_id]['quantity'] += $quantity;

    // ตรวจสอบสต็อกอีกครั้งหลังรวม
    if ($_SESSION['cart'][$product_id]['quantity'] > $available_stock) {
        $_SESSION['cart'][$product_id]['quantity'] = $available_stock; // ปรับให้ไม่เกินสต็อก
        $_SESSION['alert_message'] = "⚠️ เพิ่มสินค้าได้เพียง {$available_stock} ชิ้นเท่านั้น (เนื่องจากจำกัดสต็อก)";
        $_SESSION['alert_type'] = "warning";
    } else {
        $_SESSION['alert_message'] = "✅ เพิ่มสินค้า **{$product_data['name']}** ในตะกร้าแล้ว! (รวม {$quantity} ชิ้น)";
        $_SESSION['alert_type'] = "success";
    }
} else {
    // ถ้าเป็นสินค้าใหม่ ให้เพิ่มรายการใหม่ลงในตะกร้า
    $_SESSION['cart'][$product_id] = [
        'product_id' => $product_id,
        'name' => $product_data['name'],
        'price' => floatval($product_data['price']),
        'quantity' => $quantity,
        'image' => $product_data['product_image']
    ];
    $_SESSION['alert_message'] = "✅ เพิ่มสินค้า **{$product_data['name']}** ลงในตะกร้าแล้ว!";
    $_SESSION['alert_type'] = "success";
}


// 7. Redirect กลับไปยังหน้ารายละเอียดสินค้า
$redirect_to = $base_url . 'views/product.php?id=' . $product_id;

header('Location: ' . $redirect_to);
exit;

?>