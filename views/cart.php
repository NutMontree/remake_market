<?php
// ไฟล์: views/cart.php
// แสดงรายการสินค้าในตะกร้าและอนุญาตให้ไปยังหน้า Checkout

include '../includes/header.php';
include '../config/db_connect.php';

// 2. ดึงข้อมูลตะกร้าสินค้าจาก Session (รูปแบบ: [product_id => [name, price, quantity...]])
$session_cart = $_SESSION['cart'] ?? [];
$cart = []; // array ที่จะเก็บข้อมูลสินค้าฉบับเต็ม
$cart_total = 0.00;
$db_connected = true;

if ($conn->connect_error) {
    // จัดการข้อผิดพลาดในการเชื่อมต่อ
    $db_connected = false;
    $db_error_message = "<div class='alert alert-danger'>⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว ไม่สามารถดึงข้อมูลสินค้าในตะกร้าได้</div>";
} elseif (!empty($session_cart)) {

    // 3. เตรียม ID สินค้าสำหรับ Query
    $product_ids = array_keys($session_cart); // ID ยังคงเป็นคีย์หลัก
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));

    // 4. เตรียมคำสั่ง SQL (ดึงเฉพาะข้อมูลที่อาจมีการอัปเดต เช่น Price, Image URL)
    $sql = "SELECT product_id, name, price, product_image AS image_url 
            FROM products 
            WHERE product_id IN ($placeholders)";

    // เตรียม Statement
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // สร้าง Type String สำหรับ bind_param (ทุก ID เป็น 'i'nteger)
        $types = str_repeat('i', count($product_ids));

        // Bind parameters
        $stmt->bind_param($types, ...$product_ids);
        $stmt->execute();
        $result = $stmt->get_result();

        // 5. ดึงข้อมูลสินค้าและรวมเข้ากับ Quantity จาก Session
        while ($product = $result->fetch_assoc()) {
            $product_id = $product['product_id'];

            // 🚨 FIX: ดึง quantity จากคีย์ 'quantity' ภายใน Array ของ Session Cart
            // และตรวจสอบว่าเป็นตัวเลข
            $quantity = (int) ($session_cart[$product_id]['quantity'] ?? 0);

            if ($quantity <= 0)
                continue; // ข้ามรายการที่ไม่มีจำนวน

            // การคำนวณจะถูกต้อง เพราะ $product['price'] เป็น String ที่ PHP แปลงเป็น float ได้
            // $product['price'] มาจาก DB
            $subtotal = (float) $product['price'] * $quantity;

            // เก็บข้อมูลที่สมบูรณ์ลงใน $cart array
            $cart[$product_id] = [
                'name' => $product['name'],
                'price' => (float) $product['price'],
                'image_url' => $product['image_url'],
                'quantity' => $quantity,
                'subtotal' => $subtotal
            ];

            $cart_total += $subtotal;
        }
        $stmt->close();
    }
}

// 6. ปิดการเชื่อมต่อ DB
if ($db_connected) {
    $conn->close();
}
?>

<div class="container my-5">
    <h1 class="text-success mb-4"><i class="bi bi-cart-fill"></i> ตะกร้าสินค้าของคุณ</h1>
    
    <?php
    // ... ส่วนแสดง Alert และ DB Error message ...
    if (isset($_SESSION['alert_message'])) {
        $alert_type = $_SESSION['alert_type'] ?? 'info';
        echo '<div class="alert alert-' . $alert_type . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($_SESSION['alert_message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION['alert_message']);
        unset($_SESSION['alert_type']);
    }

    echo $db_error_message ?? '';
    ?>

    <?php if (empty($cart)): ?>
            <div class="alert alert-warning text-center p-5 shadow-lg">
                <h4 class="alert-heading fw-bold">ตะกร้าว่างเปล่า! 🧐</h4>
                <p class="lead">คุณยังไม่ได้เพิ่มสินค้า Upcycled ลงในตะกร้า</p>
                <p class="text-muted">หากต้องการดำเนินการชำระเงิน กรุณาเพิ่มสินค้าจากหน้า Marketplace ก่อน</p>
                <a href="<?= $base_url ?>views/products.php" class="btn btn-success mt-3 btn-lg"><i class="bi bi-tags"></i> เริ่มเลือกซื้อสินค้า</a>
            </div>
    <?php else: ?>
            <div class="row">
                <div class="col-lg-8">
                    <div class="list-group shadow-sm">
                        <?php foreach ($cart as $item_id => $item): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <?php
                                    // กำหนดพาธรูปภาพ
                                    $image_src = !empty($item['image_url'])
                                        ? $base_url . 'assets/images/products/' . htmlspecialchars($item['image_url'])
                                        : $base_url . 'assets/images/placeholder_product.jpg';
                                    ?>
                                    <img src="<?= $image_src ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width: 70px; height: 70px; object-fit: cover; margin-right: 15px;" class="rounded">
                            
                                    <div>
                                        <h6 class="mb-1 fw-bold"><?= htmlspecialchars($item['name']) ?></h6>
                                        <p class="mb-1 text-muted small">ราคาต่อชิ้น: ฿<?= number_format($item['price'], 2) ?></p>
                                        <p class="mb-1 text-primary fw-semibold">จำนวน: <?= $item['quantity'] ?></p>
                                    </div>
                                </div>

                                <div class="text-end">
                                    <p class="mb-1 fs-5 fw-bolder text-danger">฿<?= number_format($item['subtotal'], 2) ?></p>
                                    <a href="<?= $base_url ?>controllers/CartController.php?action=remove&product_id=<?= $item_id ?>" 
                                        class="btn btn-sm btn-outline-danger mt-1"
                                        onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบสินค้านี้ออกจากตะกร้า?');">
                                        <i class="bi bi-trash"></i> ลบ
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-lg-4 mt-4 mt-lg-0">
                    <div class="card shadow-lg border-success">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">สรุปคำสั่งซื้อ</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-muted">ราคาสินค้ารวม:</span>
                                <span class="fw-semibold">฿<?= number_format($cart_total, 2) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-muted">ค่าจัดส่ง:</span>
                                <span class="fw-semibold text-warning">฿0.00 (ฟรี)</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fs-4 fw-bolder text-danger">
                                <span>ยอดชำระสุทธิ:</span>
                                <span>฿<?= number_format($cart_total, 2) ?></span>
                            </div>
                        </div>
                        <div class="card-footer d-grid">
                            <a href="<?= $base_url ?>views/checkout.php" class="btn btn-lg btn-success">
                                <i class="bi bi-bag-check"></i> ดำเนินการชำระเงิน
                            </a>
                        </div>
                    </div>
                
                    <div class="mt-3">
                        <a href="<?= $base_url ?>views/products.php" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-left"></i> เลือกซื้อสินค้าต่อ
                        </a>
                    </div>
                </div>
            </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>