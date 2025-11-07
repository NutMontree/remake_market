<?php
// ไฟล์: views/marketplace.php

// 1. ตรวจสอบและเริ่มต้น Session และรวม Header/DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// 💡 สมมติว่า includes/header.php มีการกำหนด $base_url
include '../includes/header.php';
include '../config/db_connect.php';

$db_connected = true;
$db_status_message = '';
$result = null;
$image_base_path = $base_url . 'assets/images/products/';

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    $db_connected = false;
    $db_status_message = "<div class='alert alert-danger'>⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว ไม่สามารถแสดงสินค้าได้: {$conn->connect_error}</div>";
} else {

    // 2. ดึงข้อมูลสินค้าที่ "Active" ทั้งหมด (แก้ไข: ลบ material_used ออก)
    $sql = "SELECT p.product_id, p.name, p.description, p.price, p.product_image, p.maker_id, 
                    COALESCE(u.username, 'Unknown Maker') AS maker_username 
            FROM products p
            LEFT JOIN users u ON p.maker_id = u.user_id
            WHERE p.status = 'Active' 
            ORDER BY p.created_at DESC";

    $result = $conn->query($sql);

    // ตรวจสอบ Error ในการ Query
    if (!$result) {
        $db_connected = false;
        $db_status_message = "<div class='alert alert-danger'>❌ Error Query: {$conn->error}</div>";
    }

    // 3. ปิดการเชื่อมต่อทันทีที่ดึงข้อมูลเสร็จ
    $conn->close();
}
?>

<style>
    /* 💡 สไตล์สำหรับ Hero Header ใช้ Gradient สีเขียวที่คุณต้องการ */
    .marketplace-header {
        background: linear-gradient(135deg, #198754, #28a745);
        /* สีเขียวเข้มไปอ่อน */
        color: white;
        padding: 40px 0;
        margin-bottom: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    /* 💡 ปรับปรุง Product Card */
    .product-card-custom {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid #e0e0e0;
        /* เพิ่มขอบบางๆ ให้ดูคมชัดขึ้น */
        border-radius: 8px;
    }

    .product-card-custom:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
    }

    .card-img-container {
        height: 250px;
        /* เพิ่มความสูงรูป */
        overflow: hidden;
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
    }

    .card-img-top-custom {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .card-description-clamp {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        /* แก้ไข: เพิ่ม line-clamp มาตรฐานตามคำแนะนำ */
        line-clamp: 2;
        -webkit-line-clamp: 2;
        overflow: hidden;
        text-overflow: ellipsis;
        min-height: 40px;
        /* กำหนดความสูงขั้นต่ำเพื่อความสม่ำเสมอ */
    }
</style>

<main>
    <div class="container my-5">

        <div class="marketplace-header text-center mb-5">
            <h1 class="display-5 fw-bold"><i class="bi bi-shop me-2"></i> Upcycled Marketplace</h1>
            <p class="lead">สำรวจสินค้า Upcycled และ DIY Kit ที่สร้างสรรค์จากวัสดุเหลือใช้โดย Maker ทั่วประเทศ</p>
        </div>

        <?php if (!$db_connected): ?>
            <?php echo $db_status_message; ?>

        <?php elseif ($result && $result->num_rows > 0): ?>

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
                <?php
                // 4. วนลูปเพื่อแสดงผลสินค้า
                while ($product = $result->fetch_assoc()):
                    ?>

                    <div class="col">
                        <div class="card h-100 shadow-sm product-card-custom">

                            <div class="card-img-container">
                                <img src="<?= $image_base_path . htmlspecialchars($product['product_image']) ?>"
                                    class="card-img-top-custom" alt="<?= htmlspecialchars($product['name']) ?>">
                            </div>

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-truncate fw-bold text-dark"><?= htmlspecialchars($product['name']) ?>
                                </h5>

                                <p class="card-text text-muted small card-description-clamp flex-grow-1">
                                    <?php echo htmlspecialchars($product['description']); ?>
                                </p>

                                <span class="badge bg-success-subtle text-success mb-2 d-inline-block p-2">
                                    <i class="bi bi-person-circle me-1"></i> Maker:
                                    <?= htmlspecialchars($product['maker_username']) ?>
                                </span>

                                <p class="card-text mb-2 text-primary fw-bolder fs-5 mt-2">
                                    ฿<?= number_format($product['price'], 2) ?>
                                </p>

                                <div class="mt-auto pt-2">
                                    <a href="<?= $base_url ?>views/product_detail.php?id=<?= $product['product_id'] ?>"
                                        class="btn btn-sm btn-outline-success w-100 mb-1">
                                        <i class="bi bi-eye"></i> ดูรายละเอียด
                                    </a>

                                    <form action="<?= $base_url ?>controllers/CartController.php" method="POST" class="d-grid">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="bi bi-cart-plus me-1"></i> + ใส่ตะกร้า
                                        </button>
                                    </form>

                                </div>
                            </div>
                        </div>
                    </div>

                    <?php
                endwhile;
                ?>
            </div>

        <?php else: ?>
            <div class="alert alert-info text-center py-4">
                <h4 class="alert-heading"><i class="bi bi-info-circle me-2"></i> โล่งจัง!</h4>
                <p>ขณะนี้ยังไม่มีสินค้า Upcycled ที่พร้อมขายในระบบ ลองกลับมาดูใหม่ในภายหลังนะคะ</p>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php
// รวม Footer
include '../includes/footer.php';
?>