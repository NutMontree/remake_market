<?php
// ไฟล์: controllers/Maker/ProductController.php

// 1. ตรวจสอบสถานะและเริ่มต้น Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = "http://localhost/remake_market/";

// 2. ตรวจสอบ Role ID และสิทธิ์
require_once '../../config/roles.php';
$required_role_id = defined('ROLE_MAKER') ? ROLE_MAKER : 2;

if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != $required_role_id) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์ดำเนินการนี้";
    header('Location: ' . $base_url . 'index.php'); // Redirect ไปหน้าหลัก
    exit();
}

$user_id = $_SESSION['user_id'];
$redirect_to = $base_url . 'views/maker_dashboard/manage_products.php'; // URL Redirect เริ่มต้น

// 3. เชื่อมต่อฐานข้อมูล
include '../../config/db_connect.php';

if ($conn->connect_error) {
    $_SESSION['error'] = "การเชื่อมต่อฐานข้อมูลล้มเหลว";
    header('Location: ' . $redirect_to);
    exit();
}

// กำหนดโฟลเดอร์สำหรับเก็บรูปภาพ (ต้องตรงกับตอน Create/Update)
$upload_dir = '../../assets/images/products/';

$action = $_REQUEST['action'] ?? ''; // ใช้ $_REQUEST เพื่อรับทั้ง GET และ POST

switch ($action) {

    // ==========================================================
    // CASE CREATE: เพิ่มสินค้าใหม่ (แก้ไข Validation และเพิ่มฟิลด์)
    // ==========================================================
    case 'create':
        $redirect_to = $base_url . 'views/maker_dashboard/add_product.php'; // หากผิดพลาด ให้กลับไปหน้า Form

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = "❌ วิธีการส่งข้อมูลไม่ถูกต้อง";
            break;
        }

        // 1. รับข้อมูลจากฟอร์ม
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock_quantity = intval($_POST['stock_quantity'] ?? 0);

        // 🚨 แก้ไข Foreign Key: รับค่าเป็น String/Null ก่อนตรวจสอบ
        $category_id_raw = $_POST['category_id'] ?? null;

        $carbon_footprint = floatval($_POST['carbon_footprint'] ?? 0.00); // รับค่า Carbon Footprint
        $status = $_POST['status'] ?? 'Draft'; // รับค่า Status

        // 2. ตรวจสอบข้อมูลเบื้องต้น
        if (empty($name) || $price <= 0 || $stock_quantity < 0) {
            $_SESSION['error'] = "กรุณากรอกข้อมูลสินค้าให้ครบถ้วนและถูกต้อง (ชื่อ, ราคา, สต็อก)";
            break;
        }

        // 🚨 การตรวจสอบ Foreign Key (category_id)
        if (empty($category_id_raw) || !is_numeric($category_id_raw) || intval($category_id_raw) <= 0) {
            $_SESSION['error'] = "❌ กรุณาเลือกหมวดหมู่สินค้าที่ถูกต้อง (Foreign Key Error)";
            break; // กลับไปหน้า add_product.php พร้อม Error
        }

        // แปลง category_id ที่ผ่านการตรวจสอบแล้วเป็น Integer
        $category_id = intval($category_id_raw);


        // 3. จัดการการอัปโหลดรูปภาพ
        $image_name = '';
        $upload_path = '';

        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
            $file = $_FILES['product_image'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png'];

            if (in_array($file_ext, $allowed_exts)) {
                $image_name = 'product-' . $user_id . '-' . time() . '.' . $file_ext;
                $target_dir = $upload_dir; // ใช้ตัวแปร $upload_dir ที่กำหนดไว้ด้านบน
                $upload_path = $target_dir . $image_name;

                // ตรวจสอบและสร้างโฟลเดอร์ (ถ้าจำเป็น)
                if (!is_dir($target_dir)) {
                    if (!mkdir($target_dir, 0777, true)) {
                        $_SESSION['error'] = "เกิดข้อผิดพลาดในการกำหนดโฟลเดอร์อัปโหลด";
                        break;
                    }
                }

                if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                    $_SESSION['error'] = "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ (ตรวจสอบสิทธิ์โฟลเดอร์)";
                    break;
                }
            } else {
                $_SESSION['error'] = "ไฟล์รูปภาพไม่ถูกต้อง อนุญาตเฉพาะ JPG และ PNG เท่านั้น";
                break;
            }
        } else {
            $_SESSION['error'] = "กรุณาอัปโหลดรูปภาพสินค้า";
            break;
        }

        // 4. บันทึกข้อมูลลงในฐานข้อมูล (ปรับปรุง SQL และ Bindings ให้ครบถ้วน)
        $sql = "INSERT INTO products (maker_id, category_id, name, description, price, stock_quantity, product_image, carbon_footprint, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            // "iissdisds"
            // i: user_id (int)
            // i: category_id (int)
            // s: name (string)
            // s: description (string)
            // d: price (double)
            // i: stock_quantity (int)
            // s: product_image (string)
            // d: carbon_footprint (double)
            // s: status (string)

            $stmt->bind_param(
                "iissdisds",
                $user_id,
                $category_id, // ใช้ $category_id ที่ผ่านการตรวจสอบแล้ว
                $name,
                $description,
                $price,
                $stock_quantity,
                $image_name,
                $carbon_footprint, // เพิ่ม carbon_footprint
                $status // เพิ่ม status
            );

            if ($stmt->execute()) {
                $_SESSION['success'] = "✅ เพิ่มสินค้า '{$name}' เรียบร้อยแล้ว!";
                $redirect_to = $base_url . 'views/maker_dashboard/manage_products.php';
            } else {
                // ลบไฟล์ที่อัปโหลดไปแล้วออกหากเกิดข้อผิดพลาดในการบันทึก DB
                if (!empty($image_name) && file_exists($upload_path)) {
                    unlink($upload_path);
                }
                $_SESSION['error'] = "❌ เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL: " . $conn->error;
        }
        break;


    // ==========================================================
    // CASE UPDATE: ประมวลผลการแก้ไขสินค้า (เพิ่มฟิลด์)
    // ==========================================================
    case 'update':
        $product_id = $_POST['product_id'] ?? null;
        if ($product_id) {
            $redirect_to = $base_url . 'views/maker_dashboard/edit_product.php?id=' . $product_id;
        } else {
            $redirect_to = $base_url . 'views/maker_dashboard/manage_products.php';
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = "❌ วิธีการส่งข้อมูลไม่ถูกต้อง";
            break;
        }

        // รับค่าจาก Form
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock_quantity = intval($_POST['stock_quantity'] ?? 0);

        $category_id_raw = $_POST['category_id'] ?? null; // รับค่าเป็น String/Null ก่อนตรวจสอบ
        $carbon_footprint = floatval($_POST['carbon_footprint'] ?? 0.00); // เพิ่ม Carbon Footprint
        $status = $_POST['status'] ?? 'Draft'; // เพิ่ม Status

        $current_image = $_POST['current_image'] ?? '';
        $new_image = $current_image; // ค่าเริ่มต้นเป็นรูปภาพเดิม

        if (!$product_id || !$name || $price <= 0 || $stock_quantity < 0) {
            $_SESSION['error'] = "⚠️ กรุณากรอกข้อมูลให้ครบถ้วน";
            break;
        }

        // 🚨 การตรวจสอบ Foreign Key (category_id)
        if (empty($category_id_raw) || !is_numeric($category_id_raw) || intval($category_id_raw) <= 0) {
            $_SESSION['error'] = "❌ กรุณาเลือกหมวดหมู่สินค้าที่ถูกต้อง (Foreign Key Error)";
            break;
        }
        $category_id = intval($category_id_raw); // แปลงเป็น int

        // --- 4. จัดการการอัปโหลดรูปภาพใหม่ (ถ้ามี) ---
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
            $target_dir = $upload_dir; // ใช้ $upload_dir ที่กำหนดไว้ด้านบน
            $image_file_type = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $new_image = 'product-' . $user_id . '-' . time() . '.' . $image_file_type; // ใช้ format เดียวกับตอน create
            $target_file = $target_dir . $new_image;

            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
                // อัปโหลดสำเร็จ: ลบรูปภาพเก่า
                if ($current_image && file_exists($target_dir . $current_image) && $current_image != 'default.jpg') {
                    unlink($target_dir . $current_image);
                }
            } else {
                $_SESSION['error'] = "❌ เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ";
                break;
            }
        }
        // --- จบ: จัดการการอัปโหลดรูปภาพใหม่ ---


        // 5. Logic การ Update (ใช้ Prepared Statement - ปรับปรุง SQL)
        $sql = "UPDATE products 
                SET name = ?, description = ?, price = ?, stock_quantity = ?, product_image = ?, category_id = ?, carbon_footprint = ?, status = ?
                WHERE product_id = ? AND maker_id = ?";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            // "ssdisidsii"
            // s: name
            // s: description
            // d: price
            // i: stock_quantity
            // s: product_image
            // i: category_id
            // d: carbon_footprint (เพิ่ม)
            // s: status (เพิ่ม)
            // i: product_id
            // i: maker_id

            $stmt->bind_param(
                "ssdisidsii",
                $name,
                $description,
                $price,
                $stock_quantity,
                $new_image,
                $category_id,
                $carbon_footprint, // เพิ่ม carbon_footprint
                $status, // เพิ่ม status
                $product_id,
                $user_id
            );

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    $_SESSION['success'] = "✅ แก้ไขสินค้า ID: **" . htmlspecialchars($product_id) . "** เรียบร้อยแล้ว!";
                } else {
                    $_SESSION['alert_message'] = "ℹ️ ไม่มีการเปลี่ยนแปลงข้อมูล";
                    $_SESSION['alert_type'] = "info";
                }
            } else {
                $_SESSION['error'] = "❌ Error ในการอัปเดตข้อมูล: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL: " . $conn->error;
        }

        break;


    // ==========================================================
    // CASE DELETE: ลบสินค้า (พร้อมลบไฟล์รูปภาพ) 
    // ==========================================================
    case 'delete':
        // 💡 URL Redirect ในกรณีที่ทำสำเร็จ
        $redirect_to = $base_url . 'views/maker_dashboard/manage_products.php';

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $_SESSION['error'] = "❌ วิธีการเรียกใช้ไม่ถูกต้อง";
            break;
        }

        $product_id = intval($_GET['product_id'] ?? 0);

        if ($product_id > 0) {

            // --- 1. ดึงชื่อไฟล์รูปภาพก่อนทำการลบ ---
            $image_name = '';
            $sql_select = "SELECT product_image FROM products WHERE product_id = ? AND maker_id = ?";
            $stmt_select = $conn->prepare($sql_select);

            if ($stmt_select) {
                $stmt_select->bind_param("ii", $product_id, $user_id);
                $stmt_select->execute();
                $result = $stmt_select->get_result();

                if ($row = $result->fetch_assoc()) {
                    $image_name = $row['product_image'];
                }
                $stmt_select->close();
            } else {
                $_SESSION['error'] = "❌ เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL สำหรับดึงรูปภาพ";
                break;
            }


            // --- 2. ลบข้อมูลจากฐานข้อมูล ---
            $sql_delete = "DELETE FROM products WHERE product_id = ? AND maker_id = ?";
            $stmt = $conn->prepare($sql_delete);

            if ($stmt) {
                $stmt->bind_param("ii", $product_id, $user_id);

                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {

                        // --- 3. ลบไฟล์รูปภาพจริงออกจากเซิร์ฟเวอร์ (ถ้าไฟล์นั้นมีอยู่และไม่ใช่ไฟล์ Default) ---
                        $file_to_delete = $upload_dir . $image_name;

                        if (!empty($image_name) && file_exists($file_to_delete) && $image_name !== 'default.jpg') {
                            if (!unlink($file_to_delete)) {
                                $_SESSION['alert_message'] = "⚠️ ลบข้อมูลสินค้าสำเร็จ แต่ไม่สามารถลบไฟล์รูปภาพ '{$image_name}' ได้ (ตรวจสอบสิทธิ์ไฟล์)";
                                $_SESSION['alert_type'] = "warning";
                            }
                        }

                        if (!isset($_SESSION['alert_message'])) {
                            $_SESSION['success'] = "✅ ลบสินค้า ID: " . htmlspecialchars($product_id) . " เรียบร้อยแล้ว!";
                        }

                    } else {
                        $_SESSION['error'] = "⚠️ ไม่พบสินค้า ID " . htmlspecialchars($product_id) . " หรือสินค้าไม่ได้เป็นของคุณ";
                    }
                } else {
                    $_SESSION['error'] = "❌ Error ในการลบข้อมูล: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $_SESSION['error'] = "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL";
            }

        } else {
            $_SESSION['error'] = "⚠️ ไม่พบรหัสสินค้าที่ต้องการลบ";
        }

        break;

    // ==========================================================
    // DEFAULT
    // ==========================================================
    default:
        // ถ้าไม่มี action ที่ส่งมา (เช่น เรียก Controller โดยตรง)
        $_SESSION['error'] = "คำสั่ง Action ไม่ถูกต้อง: " . htmlspecialchars($action);
        break;
}

// 5. ปิดการเชื่อมต่อและ Redirect
$conn->close();
header('Location: ' . $redirect_to);
exit();
?>