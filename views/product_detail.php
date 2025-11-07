<?php
/**
 * File: views/product_detail.php (ฉบับปรับปรุง)
 * Description: แสดงรายละเอียดของสินค้า Upcycled แต่ละชิ้น พร้อมฟอร์มเพิ่มสินค้าลงตะกร้าที่ใช้งานได้จริง
 */

// 1. รวม Header และไฟล์เชื่อมต่อฐานข้อมูล
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../includes/header.php';
include '../config/db_connect.php';

// 2. ตรวจสอบและดึง Product ID อย่างปลอดภัย
$product_id = (int) ($_GET['id'] ?? 0);
$product = null;
$db_connected = true;

if ($product_id === 0 || !is_numeric($_GET['id'] ?? '')) {
    $_SESSION['alert_message'] = "ไม่พบรหัสสินค้าที่ต้องการ";
    $_SESSION['alert_type'] = "danger";
    header("Location: {$base_url}views/marketplace.php");
    exit;
}

if ($conn->connect_error) {
    $db_connected = false;
}

if ($db_connected) {
    // 3. คำสั่ง SQL: ดึงข้อมูลสินค้าทั้งหมด, material_used, carbon_footprint, และข้อมูล Maker
    $sql = "SELECT 
                p.*, 
                u.username AS maker_username, 
                u.user_id AS maker_id,
                u.email AS maker_email,
                c.category_name -- เพิ่มการดึงชื่อหมวดหมู่ เพื่อแสดงผลให้ผู้ใช้เห็น
            FROM products p
            JOIN users u ON p.maker_id = u.user_id 
            LEFT JOIN categories c ON p.category_id = c.category_id -- สมมติว่าตารางหมวดหมู่ชื่อ categories
            WHERE p.product_id = ? AND p.status = 'Active' LIMIT 1";

    // ใช้ Prepared Statement
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows == 1) {
            $product = $result->fetch_assoc();
        }
        $stmt->close();
    } else {
        // จัดการข้อผิดพลาด Prepared Statement
        error_log("SQL Prepare Error: " . $conn->error);
    }
    $conn->close();
}

// 4. จัดการกรณีไม่พบสินค้า/DB ล้มเหลว
if (!$product || !$db_connected) {
    $message = $db_connected ? "ไม่พบสินค้าที่คุณต้องการ หรือสินค้านี้ยังไม่พร้อมจำหน่าย" : "⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว.";
    $_SESSION['alert_message'] = $message;
    $_SESSION['alert_type'] = "danger";
    header('Location: ' . $base_url . 'views/marketplace.php');
    exit();
}

// 5. กำหนดตัวแปรสำหรับ UI
$image_filename = $product['product_image'];
$image_src = !empty($image_filename)
    ? $base_url . 'assets/images/products/' . htmlspecialchars($image_filename)
    : $base_url . 'assets/images/placeholder_product.jpg';

$stock_quantity = (int) ($product['stock_quantity'] ?? 0);
$is_in_stock = $stock_quantity > 0;

// 🚨 การจัดการตัวแปรสำหรับแสดงผลวัสดุตั้งต้นและ Carbon Footprint
$material_used = $product['material_used'] ?? 'N/A';
$carbon_footprint = (float) ($product['carbon_footprint'] ?? 0.00);

$display_material = !empty($material_used) && $material_used !== 'N/A'
    ? nl2br(htmlspecialchars($material_used))
    : '<span class="text-muted">ไม่มีข้อมูลระบุไว้</span>';
$display_carbon = ($carbon_footprint > 0)
    ? '<span class="fw-semibold text-danger">' . number_format($carbon_footprint, 2) . ' kgCO2e</span>'
    : '<span class="fw-semibold text-success">0.00 kgCO2e (เป็นกลาง)</span>';

?>

<div class="container my-5">
    <div class="card shadow-lg border-0">
        <div class="row g-0">
            <div class="col-md-6 p-4">
                <img src="<?= $image_src ?>" class="img-fluid rounded-start w-100 shadow-md"
                    alt="<?= htmlspecialchars($product['name'] ?? 'สินค้า') ?>"
                    style="max-height: 500px; object-fit: cover;">

                <div class="mt-4 text-center">
                    <span class="badge bg-success fs-6 p-2 rounded-pill">
                        <i class="bi bi-tag-fill"></i> หมวดหมู่:
                        <?= htmlspecialchars($product['category_name'] ?? 'ไม่ระบุ') ?>
                    </span>
                </div>

                <div class="mt-4 border-top pt-3 text-center">
                    <p class="text-muted mb-1">ออกแบบและผลิตโดย:</p>
                    <a href="#" class="text-decoration-none">
                        <span class="fw-bold text-warning fs-5">
                            <i class="bi bi-person-fill"></i>
                            <?= htmlspecialchars($product['maker_username'] ?? 'ไม่ระบุผู้ผลิต') ?>
                        </span>
                    </a>
                </div>
            </div>

            <div class="col-md-6 p-4 d-flex flex-column">

                <?php
                // แสดง Alert Message (จาก Session)
                if (isset($_SESSION['alert_message'])) {
                    $alert_type = $_SESSION['alert_type'] ?? 'info';
                    echo '<div class="alert alert-' . $alert_type . ' alert-dismissible fade show" role="alert">';
                    echo htmlspecialchars($_SESSION['alert_message']);
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    echo '</div>';

                    unset($_SESSION['alert_message']);
                    unset($_SESSION['alert_type']);
                }
                ?>

                <div class="card-body p-0 d-flex flex-column h-100">
                    <h1 class="card-title text-success fw-bolder mb-2">
                        <?= htmlspecialchars($product['name'] ?? 'สินค้าไม่พบ') ?>
                    </h1>

                    <h2 class="display-5 text-danger fw-bolder my-3 p-2 bg-light rounded d-inline-block">
                        ฿<?= number_format($product['price'] ?? 0, 2) ?>
                    </h2>

                    <hr class="my-3">

                    <h5 class="mt-3 fw-bold text-dark"><i class="bi bi-info-circle-fill text-success"></i>
                        รายละเอียดสินค้า</h5>
                    <div class="p-3 mb-3 bg-light rounded flex-grow-1 overflow-auto" style="max-height: 200px;">
                        <p class="card-text text-muted small">
                            <?= nl2br(htmlspecialchars($product['description'] ?? 'ไม่พบคำอธิบายสินค้า')) ?>
                        </p>
                    </div>

                    <h5 class="mt-2 fw-bold text-dark"><i class="bi bi-recycle"></i> ข้อมูล Upcycled</h5>
                    <ul class="list-unstyled small text-muted mb-4">
                        <li class="mb-1">
                            <i class="bi bi-check-circle-fill text-info me-2"></i> **วัสดุตั้งต้น:**
                            <span class="fw-semibold text-dark">
                                <?= $display_material ?>
                            </span>
                        </li>
                        <li class="mb-1">
                            <i class="bi bi-tree-fill text-success me-2"></i> **Carbon Footprint:**
                            <?= $display_carbon ?>
                        </li>
                        <li class="mb-1">
                            <i class="bi bi-box-fill text-success me-2"></i> จำนวนในสต็อก:
                            <span class="fw-semibold text-dark"><?= number_format($stock_quantity) ?> ชิ้น</span>
                        </li>
                    </ul>

                    <div class="mt-auto pt-3 border-top">
                        <?php if ($is_in_stock): ?>

                            <form action="<?= $base_url ?>actions/add_to_cart.php" method="POST">
                                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?? '' ?>">

                                <div class="row mb-3 align-items-center">
                                    <div class="col-4">
                                        <label for="quantityInput" class="form-label fw-bold mb-0">จำนวน:</label>
                                    </div>
                                    <div class="col-8">
                                        <input type="number" id="quantityInput" name="quantity"
                                            class="form-control text-center" value="1" min="1" max="<?= $stock_quantity ?>"
                                            required>
                                    </div>
                                </div>

                                <button type="submit"
                                    class="btn btn-success btn-lg w-100 mb-2 shadow-lg text-uppercase fw-bolder">
                                    <i class="bi bi-cart-plus"></i> เพิ่มลงในตะกร้า
                                </button>
                            </form>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-lg w-100 mb-2" disabled>
                                <i class="bi bi-box-seam-fill"></i> สินค้าหมดชั่วคราว
                            </button>
                        <?php endif; ?>

                        <button class="btn btn-outline-primary w-100"
                            onclick="alert('ผู้ผลิต: <?= htmlspecialchars($product['maker_username'] ?? 'ไม่ระบุ') ?> | Email: <?= htmlspecialchars($product['maker_email'] ?? 'ไม่ระบุ') ?>');">
                            <i class="bi bi-chat-dots"></i> ติดต่อผู้ผลิต
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-5 text-center">
        <a href="<?= $base_url ?>views/marketplace.php" class="btn btn-outline-secondary btn-lg"><i
                class="bi bi-arrow-left"></i> กลับไป Marketplace</a>
    </div>
</div>

<?php
include '../includes/footer.php';
?>