<?php
/**
 * File: ProductController.php
 * Description: จัดการระบบสินค้า (Product CRUD Operations) สำหรับ Maker และ Admin
 */

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 🚨 รวมไฟล์เชื่อมต่อฐานข้อมูล (ใช้ __DIR__ เพื่อความปลอดภัยหากเกิดปัญหาพาธ)
include __DIR__ . '/../config/db_connect.php';
// 🚨 รวมไฟล์กำหนดบทบาท
include __DIR__ . '/../config/roles.php';

// กำหนด URL ฐาน
$base_url = "http://localhost/remake_market/";

// พาธกลับไปหน้า Maker Dashboard
$redirect_url = $base_url . 'views/maker_dashboard.php';
// พาธกลับไปหน้า Admin Manage Products
$redirect_admin_url = $base_url . 'views/admin/manage_products.php';

// กำหนดโฟลเดอร์สำหรับเก็บรูปภาพ (ปรับพาธจาก Controller ขึ้น 1 ขั้น แล้วลง assets...)
const UPLOAD_DIR = __DIR__ . '/../assets/images/products/';

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;
$user_role_id = $_SESSION['role_id'] ?? 0;
$maker_id = $user_id; // ใช้ $maker_id แทน $user_id สำหรับ Maker Actions


// ------------------------------------------------------------------
// 0. CHECK PERMISSION 
// ------------------------------------------------------------------

// Admin Actions
if (in_array($action, ['status', 'delete_admin']) && $user_role_id != ROLE_ADMIN) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์ดำเนินการนี้ (Admin Required)";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// Maker Actions (ที่ไม่ใช่ Fetch)
if (in_array($action, ['create', 'delete', 'update']) && $user_role_id != ROLE_MAKER) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์ดำเนินการนี้ (Maker Required)";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// Maker Fetch Action (อนุญาตให้ Fetch ทำงานได้ถ้า Maker Login อยู่)
if ($action === 'fetch' && $user_role_id != ROLE_MAKER) {
    // ถ้าไม่ใช่ maker แต่พยายาม fetch ให้ error ไปเลย
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ไม่อนุญาตให้เข้าถึงข้อมูล']);
    exit();
}


// ------------------------------------------------------------------
// 1. CREATE PRODUCT LOGIC: สร้างสินค้าใหม่ (Action: create) - (MAKER)
// ------------------------------------------------------------------
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $material_used = trim($_POST['material_used'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? 'Draft');
    $is_upcycled = intval($_POST['is_upcycled'] ?? 1);
    $stock_quantity = intval($_POST['stock_quantity'] ?? 1);
    $carbon_footprint = floatval($_POST['carbon_footprint'] ?? 0);
    $image_path = '';

    if (empty($name) || empty($material_used) || $price <= 0) {
        $_SESSION['error'] = "กรุณากรอกข้อมูลสินค้าให้ครบถ้วนและถูกต้อง (ชื่อ, ราคา, วัสดุ).";
        $conn->close();
        header('Location: ' . $redirect_url);
        exit();
    }

    // A. จัดการการอัปโหลดรูปภาพ
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['product_image']['tmp_name'];
        $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('prod_') . '.' . strtolower($file_extension);
        $target_file = UPLOAD_DIR . $file_name;

        // 🟢 ตรวจสอบและสร้างโฟลเดอร์อัปโหลด
        if (!is_dir(UPLOAD_DIR)) {
            if (!mkdir(UPLOAD_DIR, 0777, true)) {
                $_SESSION['error'] = "ไม่สามารถสร้างโฟลเดอร์อัปโหลดได้";
                $conn->close();
                header('Location: ' . $redirect_url);
                exit();
            }
        }

        if (move_uploaded_file($file_tmp, $target_file)) {
            $image_path = $file_name;
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ กรุณาลองใหม่อีกครั้ง";
            $conn->close();
            header('Location: ' . $redirect_url);
            exit();
        }
    } else {
        $image_path = 'placeholder_product.jpg';
    }

    // B. บันทึกข้อมูลลงฐานข้อมูล
    $sql = "INSERT INTO products (user_id, name, price, description, material_used, product_image, status, stock_quantity, is_upcycled, carbon_footprint, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);

    $stmt->bind_param("isdsssiidd", $maker_id, $name, $price, $description, $material_used, $image_path, $status, $stock_quantity, $is_upcycled, $carbon_footprint);

    if ($stmt->execute()) {
        $product_id = $conn->insert_id;
        $_SESSION['success'] = "เพิ่มสินค้า **" . htmlspecialchars($name) . "** สำเร็จแล้ว! (รหัส: {$product_id})";
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการบันทึกสินค้า: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: ' . $redirect_url);
    exit();
}

// ------------------------------------------------------------------
// 2. DELETE PRODUCT LOGIC: ลบสินค้า (Action: delete) - (MAKER)
// ------------------------------------------------------------------
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'GET') {

    $product_id = intval($_GET['id'] ?? 0);

    if ($product_id > 0) {
        // A. ดึงชื่อไฟล์รูปภาพก่อนลบ
        $sql_select = "SELECT product_image FROM products WHERE product_id = ? AND user_id = ?";
        $stmt_select = $conn->prepare($sql_select);
        $stmt_select->bind_param("ii", $product_id, $maker_id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        $product_data = $result->fetch_assoc();
        $stmt_select->close();

        // B. ลบข้อมูลจากฐานข้อมูล
        $sql_delete = "DELETE FROM products WHERE product_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql_delete);
        $stmt->bind_param("ii", $product_id, $maker_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows === 1) {
                // C. ลบไฟล์รูปภาพจริงออกจากเซิร์ฟเวอร์ (ถ้าไม่ใช่ default)
                if ($product_data && $product_data['product_image'] != 'placeholder_product.jpg') {
                    $file_to_delete = UPLOAD_DIR . $product_data['product_image'];
                    if (file_exists($file_to_delete)) {
                        unlink($file_to_delete);
                    }
                }
                $_SESSION['success'] = "ลบสินค้า (รหัส: {$product_id}) สำเร็จ";
            } else {
                $_SESSION['error'] = "ไม่สามารถลบสินค้าได้ หรือสินค้าไม่ได้เป็นของคุณ";
            }
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการลบข้อมูล: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "รหัสสินค้าไม่ถูกต้อง";
    }

    $conn->close();
    header('Location: ' . $redirect_url);
    exit();
}

// ------------------------------------------------------------------
// 3. UPDATE PRODUCT LOGIC: แก้ไขสินค้า (Action: update) - (MAKER)
// ------------------------------------------------------------------
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_id = intval($_POST['product_id'] ?? 0);

    // 1. รับค่าที่ต้องการอัปเดต
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $material_used = trim($_POST['material_used'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = trim($_POST['status'] ?? 'Draft');
    $stock_quantity = intval($_POST['stock_quantity'] ?? 1); // เพิ่มการรับ stock_quantity

    if ($product_id <= 0 || empty($name) || empty($material_used) || $price <= 0) {
        $_SESSION['error'] = "ข้อมูลสินค้าที่ต้องการแก้ไขไม่ถูกต้อง";
        $conn->close();
        header('Location: ' . $redirect_url);
        exit();
    }

    $new_image_path = null;
    $old_image_path = null;

    // 2. จัดการรูปภาพ (ถ้ามีการอัปโหลดรูปภาพใหม่)
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {

        // A. อัปโหลดรูปภาพใหม่
        $file_tmp = $_FILES['product_image']['tmp_name'];
        $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('prod_update_') . '.' . strtolower($file_extension);
        $target_file = UPLOAD_DIR . $file_name;

        if (move_uploaded_file($file_tmp, $target_file)) {
            $new_image_path = $file_name;

            // B. ดึงชื่อรูปภาพเก่าเพื่อลบ
            $sql_old_img = "SELECT product_image FROM products WHERE product_id = ? AND user_id = ?";
            $stmt_old_img = $conn->prepare($sql_old_img);
            $stmt_old_img->bind_param("ii", $product_id, $maker_id);
            $stmt_old_img->execute();
            $result_old_img = $stmt_old_img->get_result();
            if ($row_old = $result_old_img->fetch_assoc()) {
                $old_image_path = $row_old['product_image'];
            }
            $stmt_old_img->close();

        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพใหม่";
            $conn->close();
            header('Location: ' . $redirect_url);
            exit();
        }
    }

    // 3. สร้าง SQL UPDATE Statement
    // 🟢 เพิ่ม stock_quantity ในการอัปเดต
    $sql = "UPDATE products SET name = ?, price = ?, description = ?, material_used = ?, status = ?, stock_quantity = ?, updated_at = NOW()";
    $types = "sdsisii";
    $params = [$name, $price, $description, $material_used, $status, $stock_quantity];

    // ถ้ามีรูปภาพใหม่ ให้อัปเดต path ด้วย
    if ($new_image_path) {
        $sql .= ", product_image = ?";
        $types .= "s";
        $params[] = $new_image_path;
    }

    $sql .= " WHERE product_id = ? AND user_id = ?";
    $types .= "ii";
    $params[] = $product_id;
    $params[] = $maker_id;

    // 4. เตรียมและรัน Statement (ใช้ Splat Operator ... ใน PHP 5.6+ แทน call_user_func_array)
    $stmt = $conn->prepare($sql);

    // ⚠️ ต้องสร้างอาร์เรย์ของ Reference สำหรับ bind_param
    $bind_refs = [$types];
    foreach ($params as $key => $value) {
        $bind_refs[] = &$params[$key];
    }

    call_user_func_array([$stmt, 'bind_param'], $bind_refs);


    if ($stmt->execute()) {
        if ($stmt->affected_rows >= 0) {
            // 5. ลบไฟล์เก่า (ถ้ามีการอัปโหลดรูปภาพใหม่และไฟล์เก่าไม่ใช่ placeholder)
            if ($new_image_path && $old_image_path && $old_image_path != 'placeholder_product.jpg') {
                $file_to_delete = UPLOAD_DIR . $old_image_path;
                if (file_exists($file_to_delete)) {
                    unlink($file_to_delete);
                }
            }
            $_SESSION['success'] = "แก้ไขสินค้า **" . htmlspecialchars($name) . "** (รหัส: {$product_id}) สำเร็จแล้ว!";
        } else {
            $_SESSION['error'] = "ไม่มีการเปลี่ยนแปลงข้อมูลสินค้า";
        }
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการแก้ไขสินค้า: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: ' . $redirect_url);
    exit();
}

// ------------------------------------------------------------------
// 4. FETCH SINGLE PRODUCT LOGIC: ดึงข้อมูลสินค้า 1 รายการ (Action: fetch) - (MAKER)
// * ใช้สำหรับเติมข้อมูลใน Modal แก้ไข (Edit Modal) *
// ------------------------------------------------------------------
if ($action === 'fetch' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');

    $product_id = intval($_GET['id'] ?? 0);

    if ($product_id > 0) {
        // ดึงข้อมูลสินค้าเฉพาะของ Maker คนนี้
        $sql = "SELECT product_id, name, price, status, material_used, description, product_image, stock_quantity
                FROM products WHERE product_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $product_id, $maker_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($product = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'product' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่พบสินค้าหรือคุณไม่มีสิทธิ์']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'รหัสสินค้าไม่ถูกต้อง']);
    }

    $conn->close();
    exit();
}

// ------------------------------------------------------------------
// 5. ADMIN: อนุมัติ/แก้ไขสถานะสินค้า (Action: status) - (ADMIN)
// ------------------------------------------------------------------
if ($action === 'status' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_id = intval($_POST['product_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? 'Draft');

    if ($product_id <= 0) {
        $_SESSION['error'] = "รหัสสินค้าไม่ถูกต้อง";
        $conn->close();
        header('Location: ' . $redirect_admin_url);
        exit();
    }

    // เตรียมและรัน SQL UPDATE
    $sql = "UPDATE products SET status = ?, updated_at = NOW() WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_status, $product_id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "อัปเดตสถานะสินค้า (ID: {$product_id}) เป็น **{$new_status}** เรียบร้อยแล้ว!";
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการอัปเดตสถานะ: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: ' . $redirect_admin_url);
    exit();
}

// ------------------------------------------------------------------
// 6. ADMIN: ลบสินค้าถาวร (Action: delete_admin) - (ADMIN)
// ------------------------------------------------------------------
if ($action === 'delete_admin' && $_SERVER['REQUEST_METHOD'] === 'GET') {

    $product_id = intval($_GET['id'] ?? 0);

    // A. ดึงชื่อไฟล์รูปภาพก่อนลบ
    $sql_select = "SELECT product_image FROM products WHERE product_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $product_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    $product_data = $result->fetch_assoc();
    $stmt_select->close();

    // B. ลบข้อมูลจากฐานข้อมูล
    $sql_delete = "DELETE FROM products WHERE product_id = ?";
    $stmt = $conn->prepare($sql_delete);
    $stmt->bind_param("i", $product_id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows === 1) {
            // C. ลบไฟล์รูปภาพจริงออกจากเซิร์ฟเวอร์ (ถ้าไม่ใช่ default)
            if ($product_data && $product_data['product_image'] != 'placeholder_product.jpg') {
                $file_to_delete = UPLOAD_DIR . $product_data['product_image'];
                if (file_exists($file_to_delete)) {
                    unlink($file_to_delete);
                }
            }
            $_SESSION['success'] = "Admin ลบสินค้า (รหัส: {$product_id}) สำเร็จ";
        } else {
            $_SESSION['error'] = "ไม่พบสินค้าที่ต้องการลบ";
        }
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการลบข้อมูล: " . $stmt->error;
    }
    $stmt->close();

    $conn->close();
    header('Location: ' . $redirect_admin_url);
    exit();
}


// ปิดการเชื่อมต่อในกรณีที่ไม่มี action ใดๆ ถูกเรียกใช้ (Safety close)
if (isset($conn)) {
    $conn->close();
}
?>