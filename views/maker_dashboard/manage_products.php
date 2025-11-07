<?php
// ไฟล์: views/maker_dashboard/manage_products.php
// หน้าแสดงและจัดการรายการสินค้าของ Maker

// 💡 ต้องแน่ใจว่าได้เริ่มต้น session ก่อน include header เพื่อเข้าถึง $_SESSION
session_start();
$base_url = "http://localhost/remake_market/";

// การเรียกไฟล์ต้องระวังพาธ: ../.. คือการถอย 2 ระดับจาก views/maker_dashboard/
include '../../includes/header.php';
require_once '../../config/roles.php';
include '../../config/db_connect.php';

// 1. ตรวจสอบสิทธิ์ (ต้องเป็น Maker เท่านั้น)
$required_role_id = defined('ROLE_MAKER') ? ROLE_MAKER : 2;
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != $required_role_id) {
    $_SESSION['alert_message'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    $_SESSION['alert_type'] = "danger";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$products = [];
$db_connected = true;
$db_error_message = '';

// 2. ดึงรายการสินค้าทั้งหมดของ Maker คนนี้
if ($conn->connect_error) {
    $db_connected = false;
    $db_error_message = "⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error;
} else {
    // ใช้ Prepared Statement เพื่อดึงสินค้าตาม maker_id
    $sql = "SELECT product_id, name, price, stock_quantity, created_at, product_image
            FROM products 
            WHERE maker_id = ? 
            ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        $stmt->close();
    } else {
        $db_error_message = "เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL: " . $conn->error;
    }
}
?>
<style>
    /* 5. CSS สำหรับรูปภาพสินค้าในตาราง (กำหนดขนาด 50x50px) */
    .product-img-table {
        width: 50px;
        height: 50px;
        object-fit: cover;
        /* ครอบคลุมพื้นที่และตัดส่วนเกินออก */
        border-radius: 4px;
        /* ขอบโค้งเล็กน้อย */
        border: 1px solid #dee2e6;
    }

    /* 💡 UX/UI: ปรับปรุง Action Button Group บนมือถือให้กระทัดรัด */
    @media (max-width: 991.98px) {
        .btn-group .d-lg-inline {
            display: none !important;
        }

        .btn-group .btn {
            padding: 0.375rem 0.5rem;
            /* ลด padding */
        }
    }
</style>

<main class="container my-5">
    <h1 class="text-primary mb-4"><i class="bi bi-box-seam"></i> จัดการสินค้าของฉัน</h1>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>รายการสินค้าทั้งหมด (<?= count($products) ?> ชิ้น)</h4>
        <a href="<?= $base_url ?>views/maker_dashboard/add_product.php" class="btn btn-warning btn-lg">
            <i class="bi bi-plus-circle"></i> เพิ่มสินค้าใหม่
        </a>
    </div>

    <?php
    // แสดงข้อความแจ้งเตือน (Success/Error จากการ Delete/Add/Edit)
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
    <?php endif; ?>

    <?php if (!$db_connected || !empty($db_error_message)): ?>
        <div class="alert alert-danger"><?= $db_error_message ?></div>
    <?php elseif (empty($products)): ?>
        <div class="alert alert-info text-center p-5">
            <h4 class="alert-heading fw-bold">คุณยังไม่มีสินค้าในระบบ 🧐</h4>
            <p class="lead">เริ่มต้นสร้างสรรค์ผลงาน Upcycled ชิ้นแรกของคุณได้เลย!</p>
            <a href="<?= $base_url ?>views/maker_dashboard/add_product.php" class="btn btn-warning mt-3 btn-lg">
                <i class="bi bi-upload"></i> เพิ่มสินค้าใหม่
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive shadow-sm">
            <table class="table table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>Photos</th>
                        <th>ชื่อสินค้า</th>
                        <th>ราคา</th>
                        <th>สต็อก</th>
                        <th class="d-none d-md-table-cell">วันที่เพิ่ม</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <?php
                                $image_file = htmlspecialchars($product['product_image'] ?? 'placeholder.png');
                                $image_file_clean = str_replace('\\', '/', $image_file);
                                $image_path = $base_url . 'assets/images/products/' . $image_file_clean;
                                ?>
                                <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($product['name']) ?>"
                                    class="product-img-table">
                            </td>

                            <td class="fw-bold"><?= htmlspecialchars($product['name']) ?></td>
                            <td class="fw-bold">฿<?= number_format($product['price'], 2) ?></td>
                            <td>
                                <span class="badge bg-<?= $product['stock_quantity'] > 0 ? 'success' : 'danger' ?>">
                                    <?= $product['stock_quantity'] ?>
                                </span>
                            </td>
                            <td class="small d-none d-md-table-cell"><?= date('Y-m-d', strtotime($product['created_at'])) ?>
                            </td>

                            <td class="text-center">
                                <div class="btn-group" role="group" aria-label="Product actions">
                                    <a href="<?= $base_url ?>views/maker_dashboard/edit_product.php?id=<?= $product['product_id'] ?>"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square"></i> <span class="d-none d-lg-inline">แก้ไข</span>
                                    </a>

                                    <a href="#" class="btn btn-sm btn-danger delete-btn" data-bs-toggle="modal"
                                        data-bs-target="#deleteConfirmationModal" data-id="<?= $product['product_id'] ?>"
                                        data-name="<?= htmlspecialchars($product['name']) ?>">
                                        <i class="bi bi-trash"></i> <span class="d-none d-lg-inline">ลบ</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<div class="modal fade" id="deleteConfirmationModal" tabindex="-1" aria-labelledby="deleteConfirmationModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-white text-dark border-0 shadow-lg">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title" id="deleteConfirmationModalLabel"><i
                        class="bi bi-exclamation-triangle-fill"></i> ยืนยันการลบสินค้า</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4">
                <p class="fs-5">คุณแน่ใจหรือไม่ว่าต้องการลบสินค้า <strong id="productName"></strong>?</p>
                <p class="text-danger">การดำเนินการนี้ไม่สามารถย้อนกลับได้</p>
            </div>
            <div class="modal-footer justify-content-center border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <a id="confirmDeleteButton" href="#" class="btn btn-danger">ลบสินค้าถาวร</a>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deleteConfirmationModal = document.getElementById('deleteConfirmationModal');
        const confirmDeleteButton = document.getElementById('confirmDeleteButton');
        const productNameElement = document.getElementById('productName');
        const baseUrl = '<?= $base_url ?>'; // ส่งค่า base_url จาก PHP ไปยัง JS

        // ใช้ event delegation สำหรับปุ่มลบทั้งหมด
        document.body.addEventListener('click', function (e) {
            // ตรวจสอบว่าคลิกที่ปุ่มลบที่มี class 'delete-btn' หรือไม่
            if (e.target.classList.contains('delete-btn') || e.target.closest('.delete-btn')) {
                e.preventDefault();

                // ดึงข้อมูลจากปุ่มที่ถูกคลิก หรือจาก parent ถ้าคลิกที่ไอคอน
                const button = e.target.closest('.delete-btn');
                const productId = button.getAttribute('data-id');
                const productName = button.getAttribute('data-name');

                // 1. ตั้งค่าชื่อสินค้าใน Modal
                productNameElement.textContent = productName;

                // 2. ตั้งค่า URL สำหรับปุ่มยืนยัน
                const deleteUrl = baseUrl + 'controllers/Maker/ProductController.php?action=delete&product_id=' + productId;
                confirmDeleteButton.href = deleteUrl;
            }
        });

        // ไม่ต้องใช้ new bootstrap.Modal().show() เพราะเราใช้ data-bs-toggle="modal" แล้ว
    });
</script>


<?php
// ปิดการเชื่อมต่อฐานข้อมูล (ถ้าเปิดอยู่)
if ($db_connected && isset($conn)) {
    $conn->close();
}
// รวม Footer
include '../../includes/footer.php';
?>