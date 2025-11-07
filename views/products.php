<?php
/**
 * File: views/products.php
 * Description: หน้าแสดงรายการสินค้าทั้งหมดในตลาด (Marketplace) พร้อมตัวเลือกการกรองตามหมวดหมู่
 */

// 1. ตรวจสอบสถานะและรวมไฟล์พื้นฐาน
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = "http://localhost/remake_market/"; // ตรวจสอบให้แน่ใจว่า base_url ถูกตั้งค่าอย่างถูกต้อง

include '../includes/header.php';
include '../config/db_connect.php';

// ตรวจสอบการเชื่อมต่อฐานข้อมูล
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 2. การจัดการตัวกรอง (Filtering)
$filter_category_id = (int) ($_GET['category_id'] ?? 0);
$where_clause = "p.status = 'Active'"; // กรองเฉพาะสินค้าที่พร้อมใช้งาน
$bind_types = "";
$bind_params = [];

if ($filter_category_id > 0) {
    $where_clause .= " AND p.category_id = ?";
    $bind_types = "i";
    $bind_params[] = $filter_category_id;
}

// 3. คำสั่ง SQL สำหรับดึงสินค้า
// JOIN ตาราง categories เพื่อดึงชื่อหมวดหมู่มาแสดง
$sql = "SELECT p.*, c.category_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE $where_clause
        ORDER BY p.product_id DESC";

$products = [];
$db_error = false;

if ($stmt = $conn->prepare($sql)) {
    // ผูกค่าพารามิเตอร์ถ้ามีตัวกรอง
    if (!empty($bind_params)) {
        // ใช้ฟังก์ชัน call_user_func_array สำหรับ bind_param ที่มีพารามิเตอร์หลากหลาย
        $stmt->bind_param($bind_types, ...$bind_params);
    }

    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $products = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $db_error = true;
        error_log("SQL Execute Error: " . $stmt->error);
    }
    $stmt->close();
} else {
    $db_error = true;
    error_log("SQL Prepare Error: " . $conn->error);
}

// 4. ดึงรายการหมวดหมู่ทั้งหมดสำหรับแถบตัวกรอง
$categories = [];
$cat_sql = "SELECT category_id, category_name FROM categories ORDER BY category_name";
$cat_result = $conn->query($cat_sql);
if ($cat_result) {
    $categories = $cat_result->fetch_all(MYSQLI_ASSOC);
}

$conn->close(); // ปิดการเชื่อมต่อ DB

// จัดการข้อความแจ้งเตือน (Alerts)
$alert_message = $_SESSION['alert_message'] ?? null;
$alert_type = $_SESSION['alert_type'] ?? 'info';
if ($alert_message) {
    unset($_SESSION['alert_message']);
    unset($_SESSION['alert_type']);
}
?>

<div class="container my-5">
    <h2 class="text-center mb-4 fw-bold text-success">♻️ Remake Market Place</h2>
    <p class="text-center text-muted mb-5">เลือกซื้อสินค้า Upcycled ที่เป็นมิตรต่อสิ่งแวดล้อมจากผู้สร้างสรรค์ทั่วประเทศ
    </p>

    <?php if ($alert_message): ?>
        <div class="alert alert-<?= htmlspecialchars($alert_type) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alert_message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-center mb-4 border-bottom pb-3">
        <a href="<?= $base_url ?>views/products.php"
            class="btn btn-<?= $filter_category_id === 0 ? 'success' : 'outline-success' ?> btn-sm me-2 mb-2">
            ทั้งหมด
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= $base_url ?>views/products.php?category_id=<?= $cat['category_id'] ?>"
                class="btn btn-<?= $filter_category_id == $cat['category_id'] ? 'success' : 'outline-success' ?> btn-sm me-2 mb-2">
                <?= htmlspecialchars($cat['category_name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php
    $current_category = "ทั้งหมด";
    if ($filter_category_id > 0) {
        $found_cat = array_filter($categories, fn($c) => $c['category_id'] == $filter_category_id);
        if (!empty($found_cat)) {
            $current_category = array_values($found_cat)[0]['category_name'];
        }
    }
    ?>
    <h4 class="mb-4 text-center">สินค้าในหมวดหมู่: <span
            class="badge bg-primary fs-6"><?= htmlspecialchars($current_category) ?></span></h4>

    <?php if ($db_error): ?>
        <div class="alert alert-danger text-center">ขออภัย! เกิดข้อผิดพลาดในการดึงข้อมูลสินค้า กรุณาลองใหม่ในภายหลัง</div>
    <?php elseif (empty($products)): ?>
        <div class="alert alert-warning text-center">
            <i class="bi bi-box-seam-fill"></i> ไม่พบสินค้าที่ตรงกับเงื่อนไขการค้นหา
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($products as $product): ?>
                <?php
                $stock = (int) ($product['stock_quantity'] ?? 0);
                $image_filename = $product['product_image'] ?? '';
                $image_src = !empty($image_filename)
                    ? $base_url . 'assets/images/products/' . htmlspecialchars($image_filename)
                    : $base_url . 'assets/images/placeholder_product.jpg';
                ?>
                <div class="col">
                    <div class="card h-100 shadow-sm border-0 product-card">
                        <img src="<?= $image_src ?>" class="card-img-top" alt="<?= htmlspecialchars($product['name']) ?>"
                            style="height: 250px; object-fit: cover;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-success fw-bold">
                                <?= htmlspecialchars($product['name']) ?>
                            </h5>
                            <p class="card-text text-muted small flex-grow-1"
                                style="display: -webkit-box; -webkit-box-orient: vertical; line-clamp: 2;  -webkit-line-clamp: 2;  overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($product['description']) ?>
                            </p>
                            <span class="badge bg-info text-dark mb-2 align-self-start">
                                <i class="bi bi-tag-fill"></i> <?= htmlspecialchars($product['category_name'] ?? 'ไม่ระบุ') ?>
                            </span>

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <h4 class="text-danger fw-bolder mb-0">
                                    ฿<?= number_format($product['price'] ?? 0, 2) ?>
                                </h4>

                                <span class="text-<?= $stock > 0 ? 'success' : 'danger' ?> small fw-bold">
                                    <i class="bi bi-box-fill"></i> สต็อก: <?= number_format($stock) ?>
                                </span>
                            </div>

                            <div class="mt-3">
                                <a href="<?= $base_url ?>views/product_detail.php?id=<?= $product['product_id'] ?>"
                                    class="btn btn-outline-success w-100 btn-sm">
                                    <i class="bi bi-search"></i> ดูรายละเอียด
                                </a>

                                <?php if ($stock > 0): ?>
                                    <form action="<?= $base_url ?>actions/add_to_cart.php" method="POST" class="d-grid mt-2">
                                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-success w-100 btn-sm">
                                            <i class="bi bi-cart-plus"></i> ซื้อเลย
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-secondary w-100 btn-sm mt-2" disabled>
                                        <i class="bi bi-x-circle"></i> สินค้าหมด
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>