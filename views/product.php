<?php
/**
 * File: views/product.php
 * Description: แสดงรายละเอียดของสินค้า Upcycled แต่ละชิ้น พร้อมฟอร์มเพิ่มสินค้าลงตะกร้า
 */

// 1. รวม Header และการเชื่อมต่อฐานข้อมูล
include '../includes/header.php';
include '../config/db_connect.php';

// 2. ตรวจสอบและดึง Product ID อย่างปลอดภัย
// (สมมติว่า $base_url ถูกกำหนดใน header.php แล้ว)
$product_id = (int) ($_GET['id'] ?? 0);
$product = null;

if ($product_id === 0) {
    // ถ้าไม่มี ID หรือ ID เป็น 0 ให้ส่งกลับไปหน้า Marketplace
    header("Location: {$base_url}views/products.php");
    exit;
}

// 3. คำสั่ง SQL สำหรับดึงรายละเอียดสินค้าและชื่อผู้ผลิต (JOIN users)
$sql = "SELECT p.*, u.username AS maker_name, u.email AS maker_email 
        FROM products p
        JOIN users u ON p.maker_id = u.user_id 
        WHERE p.product_id = ? AND p.status = 'Active' LIMIT 1";

// 4. ดำเนินการ Query ด้วย Prepared Statement
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows == 1) {
        $product = $result->fetch_assoc();
    }
    $stmt->close();
}

// 🚨 FIX 1: จัดการกรณีไม่พบสินค้าทันที
if ($product === null) {
    echo '<div class="container my-5 text-center">';
    echo '  <h1 class="text-danger"><i class="bi bi-exclamation-triangle-fill"></i> ข้อผิดพลาด!</h1>';
    echo '  <p class="lead">ไม่พบสินค้า Upcycled ที่คุณร้องขอ หรือสินค้านั้นไม่มีสถานะเป็น Active</p>';
    echo '  <a href="' . $base_url . 'views/marketplace.php" class="btn btn-primary btn-lg mt-3"><i class="bi bi-arrow-left"></i> กลับไป Marketplace</a>';
    echo '</div>';
    include '../includes/footer.php';
    $conn->close();
    exit;
}
// 🚨 END FIX 1: เมื่อผ่านจุดนี้ไปได้ ตัวแปร $product จะมีข้อมูลเสมอ

// 🚨 FIX 2: ลบโค้ด Query ซ้ำซ้อนที่ไม่ได้ใช้ (โค้ดต่อไปนี้ถูกลบออกไปแล้ว)
/*
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    // แสดงสินค้า
} else {
    // ไม่มีสินค้า
    echo "<b>ข้อผิดพลาด!</b> ไม่พบสินค้า Upcycled ที่คุณร้องขอ"; // <--- โค้ดนี้
}
*/


// กำหนดพาธรูปภาพ
$image_filename = $product['product_image'];
$image_src = !empty($image_filename)
    ? $base_url . 'assets/images/products/' . htmlspecialchars($image_filename)
    : $base_url . 'assets/images/placeholder_product.jpg';

// **********************************************************************
// กำหนด Stock Quantity และสถานะ (ปลอดภัยเพราะมีการดัก $product = null ด้านบนแล้ว)
$stock_quantity = (int) ($product['stock_quantity'] ?? 0);
$is_in_stock = $stock_quantity > 0;
// **********************************************************************
?>

<div class="container my-5">
    <div class="card shadow-lg border-0">
        <div class="row g-0">
            <div class="col-md-6 p-4">
                <img src="<?= $image_src ?>" class="img-fluid rounded-start w-100 shadow-md"
                    alt="<?= htmlspecialchars($product['name'] ?? 'สินค้า') ?>"
                    style="max-height: 500px; object-fit: cover;">

                <div class="mt-4 text-center">
                    <span class="badge bg-success fs-6 p-2 rounded-pill"><i class="bi bi-tag-fill"></i>
                        <?= htmlspecialchars($product['category'] ?? 'ไม่ระบุหมวดหมู่') ?></span>
                </div>

                <div class="mt-4 border-top pt-3 text-center">
                    <p class="text-muted mb-1">ออกแบบและผลิตโดย:</p>
                    <a href="#" class="text-decoration-none">
                        <span class="fw-bold text-primary fs-5"><i class="bi bi-person-fill"></i>
                            <?= htmlspecialchars($product['maker_name'] ?? 'ไม่ระบุผู้ผลิต') ?></span>
                    </a>
                </div>
            </div>

            <div class="col-md-6 p-4 d-flex flex-column">

                <?php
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
                        ข้อมูลเพิ่มเติม</h5>
                    <div class="p-3 mb-3 bg-light rounded flex-grow-1 overflow-auto" style="max-height: 200px;">
                        <p class="card-text text-muted small">
                            <?= nl2br(htmlspecialchars($product['description'] ?? 'ไม่พบคำอธิบายสินค้า')) ?>
                        </p>
                    </div>

                    <h5 class="mt-2 fw-bold text-dark"><i class="bi bi-globe-americas"></i> คุณค่าทางสิ่งแวดล้อม</h5>
                    <ul class="list-unstyled small text-muted mb-4">
                        <li class="mb-1"><i class="bi bi-tree-fill text-success me-2"></i> Carbon Footprint:
                            <span
                                class="fw-semibold text-dark"><?= number_format($product['carbon_footprint'] ?? 0, 2) ?>
                                kgCO2e</span>
                        </li>
                        <li class="mb-1"><i class="bi bi-box-fill text-success me-2"></i> จำนวนในสต็อก:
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
                            onclick="alert('ผู้ผลิต: <?= htmlspecialchars($product['maker_name'] ?? 'ไม่ระบุ') ?> | Email: <?= htmlspecialchars($product['maker_email'] ?? 'ไม่ระบุ') ?>');">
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

<?php include '../includes/footer.php';
$conn->close(); // ปิดการเชื่อมต่อฐานข้อมูล
?>