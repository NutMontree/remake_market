<?php
// ไฟล์: views/index.php

// 🚨 แก้ไข: ถอยหลัง 1 ระดับจาก views/ ไปยัง includes/
include '../includes/header.php';
// 🚨 แก้ไข: ถอยหลัง 1 ระดับจาก views/ ไปยัง config/
include '../config/db_connect.php';

// 💡 แก้ไข: ตรวจสอบสถานะ Maker (ตัวแปรนี้ควรกำหนดใน header.php หรือมีการ include ไฟล์ roles.php)
// ถ้า $is_maker ยังไม่ได้ถูกกำหนด อาจเกิด Notice ได้
$is_maker = $_SESSION['role_id'] ?? 0 == (defined('ROLE_MAKER') ? ROLE_MAKER : 2);

$db_connected = true;
$db_status_message = '';

if ($conn->connect_error) { // ตรวจสอบการเชื่อมต่อ
    $db_connected = false;
    $db_status_message = "<div class='alert alert-danger'>⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error . "</div>";
}
?>

<main>
    <div class="container my-5">
        <h1 class="text-success">ยินดีต้อนรับสู่ Remake Market!</h1>
        <p class="lead">แหล่งรวมสินค้า Upcycled และ DIY Kit จาก Maker ผู้สร้างสรรค์</p>

        <?php if (!$db_connected): ?>
            <?php echo $db_status_message; ?>
        <?php else: ?>

            <h2 class="mt-5 mb-3">สินค้าแนะนำล่าสุด</h2>
            <div class="row row-cols-1 row-cols-md-3 g-4">
                <?php
                // ดึงสินค้าแนะนำ 3 ชิ้น (ต้อง Active เท่านั้น)
                $sql = "SELECT p.product_id, p.name, p.price, p.product_image 
                        FROM products p
                        WHERE p.status = 'Active' 
                        ORDER BY p.created_at DESC 
                        LIMIT 3";

                $result = $conn->query($sql);

                if ($result && $result->num_rows > 0):
                    while ($product = $result->fetch_assoc()):
                        ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm">
                                <img src="<?= $base_url ?>assets/images/products/<?= htmlspecialchars($product['product_image']) ?>"
                                    class="card-img-top" alt="<?= htmlspecialchars($product['name']) ?>"
                                    style="height: 200px; object-fit: cover;">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                                    <p class="text-success fw-bold">฿<?= number_format($product['price'], 2) ?></p>
                                    <a href="<?= $base_url ?>views/product_detail.php?id=<?= $product['product_id'] ?>"
                                        class="btn btn-sm btn-outline-primary">ดูรายละเอียด</a>
                                </div>
                            </div>
                        </div>
                        <?php
                    endwhile;
                else:
                    ?>
                    <div class="col-12">
                        <p class="text-muted">ไม่มีสินค้าแนะนำในขณะนี้</p>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>

        <div class="mt-5 text-center">

            <?php
            // 🚨 Logic การแสดงปุ่ม: ตรวจสอบว่าเป็น Maker หรือไม่ 🚨
            if (isset($_SESSION['role_id']) && ($_SESSION['role_id'] == (defined('ROLE_MAKER') ? ROLE_MAKER : 2))):
                ?>
                <a href="<?= $base_url ?>views/maker_dashboard/add_product.php" class="btn btn-lg btn-warning shadow-sm">
                    <i class="bi bi-box-seam-fill"></i> **เพิ่มสินค้า Upcycled ใหม่**
                </a>
                <a href="<?= $base_url ?>views/products.php" class="btn btn-lg btn-outline-success ms-2">
                    <i class="bi bi-cart"></i> ดู Marketplace
                </a>
            <?php else: ?>
                <a href="<?= $base_url ?>views/products.php" class="btn btn-lg btn-success">
                    <i class="bi bi-cart"></i> **ดูสินค้าทั้งหมดใน Marketplace**
                </a>
            <?php endif; ?>

        </div>

    </div>
</main>

<?php
// ปิดการเชื่อมต่อฐานข้อมูล (ถ้าเปิดอยู่)
if ($db_connected && isset($conn)) {
    $conn->close();
}
// ⚠️ สำคัญ: ลบ include '../maker_dashboard/manage_products.php'; ออก
// รวม Footer
include '../includes/footer.php';
?>