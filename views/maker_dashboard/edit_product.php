<?php
// ไฟล์: views/maker_dashboard/edit_product.php
// หน้าแสดง Form สำหรับแก้ไขข้อมูลสินค้า

// 1. ตรวจสอบสถานะและเริ่มต้น Session (ป้องกัน Notice)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = "http://localhost/remake_market/";

// การเรียกไฟล์ต้องระวังพาธ: ../.. คือการถอย 2 ระดับจาก views/maker_dashboard/
include '../../includes/header.php';
require_once '../../config/roles.php';
include '../../config/db_connect.php';

// 2. ตรวจสอบสิทธิ์ (ต้องเป็น Maker เท่านั้น)
$required_role_id = defined('ROLE_MAKER') ? ROLE_MAKER : 2;
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != $required_role_id) {
    $_SESSION['alert_message'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    $_SESSION['alert_type'] = "danger";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product = null;
$product_id = $_GET['id'] ?? null;
$db_error_message = '';
$db_connected = true;

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    $db_error_message = "⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error;
    $db_connected = false;
}

// ตรวจสอบ ID และดึงข้อมูลสินค้าเดิม
if ($db_connected) {
    if (!$product_id || !is_numeric($product_id)) {
        $db_error_message = "⚠️ ไม่พบรหัสสินค้าที่ต้องการแก้ไข";
    } else {
        // 3. ดึงข้อมูลสินค้าโดยใช้ Prepared Statement และตรวจสอบ maker_id
        $sql = "SELECT product_id, name, description, price, stock_quantity, product_image, category_id
                FROM products 
                WHERE product_id = ? AND maker_id = ?";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("ii", $product_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $product = $result->fetch_assoc();
            } else {
                $db_error_message = "ไม่พบสินค้า ID " . htmlspecialchars($product_id) . " หรือคุณไม่มีสิทธิ์แก้ไขสินค้านี้";
            }
            $stmt->close();
        } else {
            $db_error_message = "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL: " . $conn->error;
        }
    }
}


// 4. ดึงรายการ Category เพื่อใช้ใน Dropdown (พร้อมป้องกัน Error)
$categories = [];
if ($db_connected && empty($db_error_message)) {
    $cat_result = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");

    // 🚨 แก้ไข Error: Call to a member function fetch_assoc() on bool
    if ($cat_result !== false) {
        while ($row = $cat_result->fetch_assoc()) {
            $categories[] = $row;
        }
    } else {
        $db_error_message = "❌ Error ในการดึงข้อมูลหมวดหมู่: " . $conn->error;
    }
}
?>

<main class="container my-5">
    <h1 class="text-primary mb-4"><i class="bi bi-pencil-square"></i> แก้ไขสินค้า</h1>
    
    <?php
    // แสดงข้อความแจ้งเตือน (Success/Error จาก ProductController.php)
    if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success']);
                unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
    <?php elseif (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error']);
                unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
    <?php elseif (isset($_SESSION['alert_message']) && $_SESSION['alert_type'] == 'info'): // สำหรับกรณีไม่มีการเปลี่ยนแปลงข้อมูล ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['alert_message']);
                unset($_SESSION['alert_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
    <?php endif; ?>

    <?php if ($db_error_message): ?>
            <div class="alert alert-danger"><?= $db_error_message ?></div>
            <a href="<?= $base_url ?>views/maker_dashboard/manage_products.php" class="btn btn-secondary mt-3">
                <i class="bi bi-arrow-left"></i> กลับสู่หน้าจัดการสินค้า
            </a>
    <?php elseif ($product): ?>
        
            <div class="card shadow-lg p-4">
                <form action="<?= $base_url ?>controllers/Maker/ProductController.php" method="POST" enctype="multipart/form-data">
                
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($product['product_image']) ?>">

                    <div class="mb-3">
                        <label for="name" class="form-label">ชื่อสินค้า</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?= htmlspecialchars($product['name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">คำอธิบาย</label>
                        <textarea class="form-control" id="description" name="description" rows="5" required><?= htmlspecialchars($product['description']) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="price" class="form-label">ราคา (฿)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" 
                                   value="<?= htmlspecialchars($product['price']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="stock_quantity" class="form-label">จำนวนในสต็อก</label>
                            <input type="number" min="0" class="form-control" id="stock_quantity" name="stock_quantity" 
                                   value="<?= htmlspecialchars($product['stock_quantity']) ?>" required>
                        </div>
                    </div>
                
                    <div class="mb-3">
                        <label for="category_id" class="form-label">หมวดหมู่</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" 
                                        <?= $cat['category_id'] == $product['category_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">รูปภาพปัจจุบัน:</label>
                        <img src="<?= $base_url ?>assets/images/products/<?= htmlspecialchars($product['product_image']) ?>" 
                             alt="<?= htmlspecialchars($product['name']) ?>" style="max-width: 150px; height: auto;" class="img-thumbnail mb-2">
                        <input type="file" class="form-control" id="product_image" name="product_image" accept="image/*">
                        <div class="form-text">เลือกไฟล์ใหม่เพื่อแทนที่รูปภาพเดิม</div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <a href="<?= $base_url ?>views/maker_dashboard/manage_products.php" class="btn btn-outline-secondary me-2">ยกเลิก</a>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-floppy"></i> บันทึกการแก้ไข
                        </button>
                    </div>
                </form>
            </div>
        
    <?php endif; ?>
</main>

<?php
// 6. ปิดการเชื่อมต่อฐานข้อมูล
if (isset($conn) && $db_connected) {
    $conn->close();
}
include '../../includes/footer.php';
?>