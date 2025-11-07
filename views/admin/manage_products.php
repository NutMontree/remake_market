<?php
// ไฟล์: views/admin/manage_products.php

// 🚨 ต้องรวมไฟล์ roles.php เพื่อให้ ROLE_ADMIN ทำงาน
include '../../config/roles.php';
// รวม Header
include '../../includes/header.php';
// รวมไฟล์เชื่อมต่อฐานข้อมูล
require_once '../../config/db_connect.php'; // ใช้ require_once เพื่อให้แน่ใจว่าการเชื่อมต่อมีอยู่

// ตรวจสอบสิทธิ์การเข้าถึง: ต้องเป็น Admin ที่ Login แล้วเท่านั้น
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != ROLE_ADMIN) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (Admin Required).";
    // ⚠️ ต้องใช้ $base_url ที่ถูกต้องเสมอ!
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// ----------------------------------------------------
// 🔑 PHP Logic: ดึงข้อมูลสินค้าทั้งหมด
// ----------------------------------------------------
$products = [];
$db_connected = true;

if (isset($conn) && $conn->connect_error) {
    $db_connected = false;
    $db_status_message = "<div class='alert alert-danger'>⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error . "</div>";
}

if ($db_connected) {
    // SQL: ดึงข้อมูลสินค้าและชื่อผู้ใช้ (Maker)
    $sql = "SELECT p.product_id, p.name, p.price, p.status, p.maker_id, u.username AS maker_username
        FROM products p
        JOIN users u ON p.maker_id = u.user_id 
        ORDER BY p.product_id DESC";

    $result = $conn->query($sql);

    if ($result) {
        $products = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $db_status_message = "<div class='alert alert-danger'>⚠️ เกิดข้อผิดพลาดในการดึงข้อมูล: " . $conn->error . "</div>";
    }
}
?>

<main>
    <div class="container my-5">
        <h1 class="mb-4 text-danger"><i class="bi bi-shield-lock"></i> Admin: จัดการสินค้าทั้งหมด</h1>
        <p class="text-muted">ตรวจสอบและอนุมัติสินค้าที่ Maker เสนอเพื่อลงขายใน Marketplace</p>

        <?php
        // แสดงข้อความแจ้งเตือน (Success/Error)
        if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif;

        if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif;

        if (isset($db_status_message)):
            echo $db_status_message;
        endif;
        ?>

        <hr>

        <h2 class="mb-3">รายการสินค้าทั้งหมดในระบบ</h2>
        <div class="table-responsive">
            <table id="adminProductTable" class="table table-striped table-bordered">
                <thead class="bg-light">
                    <tr>
                        <th>ชื่อผู้ขาย</th>
                        <th>ชื่อสินค้า</th>
                        <th>Maker</th>
                        <th>ราคา</th>
                        <th>สถานะปัจจุบัน</th>
                        <th>จัดการสถานะ</th>
                        <th>ลบ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">ไม่พบรายการสินค้าในระบบ</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <?php
                            // กำหนดสีแถวตามสถานะ
                            $row_class = match ($product['status']) {
                                'Draft' => 'table-warning',
                                'Active' => 'table-success-light',
                                default => ''
                            };
                            // กำหนดสี Badge ตามสถานะ
                            $badge_class = match ($product['status']) {
                                'Active' => 'success',
                                'Draft' => 'secondary',
                                default => 'danger' // สำหรับ Rejected หรือ Sold Out
                            };
                            ?>
                            <tr class="<?= $row_class; ?>">


                                <td><?= htmlspecialchars($product['maker_username']) ?></td>
                                <td><?= htmlspecialchars($product['name']) ?></td>
                                <td><?= htmlspecialchars($product['maker_username']) ?></td>
                                <td>฿<?= number_format($product['price'], 2) ?></td>
                                <td>
                                    <span class="badge bg-<?= $badge_class; ?>">
                                        <?= htmlspecialchars($product['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form action="../../controllers/ProductController.php?action=status" method="POST"
                                        class="d-inline-flex status-form">
                                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                        <select name="status" class="form-select form-select-sm me-2 status-select" required>
                                            <option value="Draft" <?= ($product['status'] == 'Draft') ? 'selected' : ''; ?>>Draft
                                            </option>
                                            <option value="Active" <?= ($product['status'] == 'Active') ? 'selected' : ''; ?>>
                                                Active (อนุมัติ)</option>
                                            <option value="Rejected" <?= ($product['status'] == 'Rejected') ? 'selected' : ''; ?>>
                                                Rejected</option>
                                            <option value="Sold Out" <?= ($product['status'] == 'Sold Out') ? 'selected' : ''; ?>>
                                                Sold Out</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary d-none">Save</button>
                                    </form>
                                </td>
                                <td>
                                    <a href="../../controllers/ProductController.php?action=delete_admin&id=<?= $product['product_id'] ?>"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('🚨 Admin: ยืนยันการลบสินค้า <?= htmlspecialchars($product['name']) ?>?');">ลบถาวร</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</main>

<script>
    // 🟢 JavaScript สำหรับการ Submit Form อัตโนมัติเมื่อเลือกสถานะ
    // *** ส่วนนี้จะทำงานได้ต่อเมื่อ jQuery (ตัวแปร $) ถูกโหลดแล้วเท่านั้น ***
    $(document).ready(function () {
        // ดักจับการเปลี่ยนแปลงใน Dropdown ที่มี class 'status-select'
        $('.status-select').on('change', function () {
            $(this).closest('form.status-form').submit();
        });
    });
</script>

<?php
// ปิดการเชื่อมต่อฐานข้อมูล
if (isset($conn) && $db_connected) {
    $conn->close();
}
// รวม Footer
include '../../includes/footer.php';
?>