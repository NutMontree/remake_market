<?php
// 1. เริ่มต้น Session (สำคัญมากสำหรับการใช้งานตะกร้า)
session_start();

// 2. ข้อมูลสินค้าจำลอง (Mock Database)
$products = [
    1 => ['name' => 'เสื้อยืดรุ่น Remake Market', 'price' => 350.00],
    2 => ['name' => 'แก้วกาแฟโลโก้ Green Digital', 'price' => 180.00],
    3 => ['name' => 'สมุดโน้ตกระดาษรีไซเคิล A5', 'price' => 85.00],
];

// 3. ตรรกะ: เพิ่มสินค้าลงตะกร้า
if (isset($_POST['add_to_cart'], $_POST['product_id'])) {
    $product_id = (int) $_POST['product_id'];

    // ตรวจสอบว่าสินค้ามีอยู่จริงในฐานข้อมูลจำลองหรือไม่
    if (isset($products[$product_id])) {

        // ถ้ายังไม่มีตะกร้า ให้สร้างตะกร้าใหม่
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        // ถ้าสินค้ามีอยู่ในตะกร้าแล้ว: เพิ่มจำนวน
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += 1;
        }
        // ถ้าเป็นสินค้าใหม่: เพิ่มรายการใหม่
        else {
            $_SESSION['cart'][$product_id] = [
                'name' => $products[$product_id]['name'],
                'price' => $products[$product_id]['price'],
                'quantity' => 1
            ];
        }
    }

    // ป้องกันการเพิ่มสินค้าซ้ำเมื่อ Refresh หน้า
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// 4. ตรรกะ: คำนวณยอดรวมในตะกร้า
$total_price = 0;
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total_price += $item['price'] * $item['quantity'];
        $cart_count += $item['quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Remake Market: ระบบตะกร้าและค้นหา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">

    <h1 class="mb-4">Marketplace จำลอง</h1>

    <?php include 'search_form.php'; ?>

    <hr>

    <div class="row">
        <div class="col-md-8">
            <h2 class="mb-3">รายการสินค้า (Products)</h2>
            <div class="row">
                <?php foreach ($products as $id => $product): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                                <p class="card-text text-success fs-5">
                                    ฿ <?= number_format($product['price'], 2) ?>
                                </p>
                                <form method="POST">
                                    <input type="hidden" name="product_id" value="<?= $id ?>">
                                    <button type="submit" name="add_to_cart" class="btn btn-primary w-100">
                                        <i class="fas fa-cart-plus"></i> เพิ่มลงตะกร้า
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-md-4">
            <h2 class="mb-3">🛒 ตะกร้าสินค้าของคุณ (<?= $cart_count ?> ชิ้น)</h2>
            <div class="card bg-light shadow-sm">
                <div class="card-body">
                    <?php if (empty($_SESSION['cart'])): ?>
                            <p class="text-muted">ยังไม่มีสินค้าในตะกร้าเลยค่ะ</p>
                    <?php else: ?>
                            <ul class="list-group mb-3">
                                <?php foreach ($_SESSION['cart'] as $id => $item): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div class="me-auto">
                                                <div class="fw-bold"><?= htmlspecialchars($item['name']) ?></div>
                                                <small class="text-muted">จำนวน: <?= $item['quantity'] ?> ชิ้น</small>
                                            </div>
                                            <span class="badge bg-secondary rounded-pill">
                                                ฿ <?= number_format($item['price'] * $item['quantity'], 2) ?>
                                            </span>
                                        </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="d-flex justify-content-between fw-bold fs-5">
                                <span>ยอดรวมทั้งหมด:</span>
                                <span class="text-danger">฿ <?= number_format($total_price, 2) ?></span>
                            </div>
                            <a href="#" class="btn btn-success mt-3 w-100">ดำเนินการชำระเงิน</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>
</body>
</html>