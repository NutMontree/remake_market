<?php
// ไฟล์: views/checkout.php
// ขั้นตอนการชำระเงิน (ระบุที่อยู่และยืนยันคำสั่งซื้อ)

include '../includes/header.php';

// ตรวจสอบว่ามีสินค้าในตะกร้าหรือไม่
if (empty($_SESSION['cart'])) {
    $_SESSION['error'] = "กรุณาเพิ่มสินค้าในตะกร้าก่อนดำเนินการชำระเงิน";
    header("Location: {$base_url}views/cart.php");
    exit;
}

// ตรวจสอบว่าล็อกอินอยู่หรือไม่ (Checkout ต้องล็อกอิน)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "กรุณาเข้าสู่ระบบเพื่อดำเนินการชำระเงิน";
    header("Location: {$base_url}views/login.php");
    exit;
}

// คำนวณราคารวมอีกครั้ง
$cart_total = 0.00;
foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
}

$error = $_GET['error'] ?? '';
$success_message = '';

// ------------------------------------------------------------------
// Order Finalization Logic (Simulation)
// ------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['place_order'])) {
    // NOTE: ในโค้ดจริงจะต้องมีการบันทึก Order ลงในตาราง orders, order_items
    // และทำธุรกรรมการชำระเงินจริง 

    // Simulation: บันทึกข้อมูลที่อยู่ (สมมติว่าสำเร็จ)
    $address = htmlspecialchars($_POST['address'] ?? 'ไม่ระบุ');
    $payment_method = htmlspecialchars($_POST['payment_method'] ?? 'COD');

    // เคลียร์ตะกร้าสินค้า
    unset($_SESSION['cart']);

    // ตั้งค่าข้อความสำเร็จ
    $success_message = "✅ การสั่งซื้อของคุณสำเร็จแล้ว! เราได้ทำการยืนยันยอดเงิน ฿" . number_format($cart_total, 2) . " รายละเอียดจะถูกส่งไปยังอีเมลของคุณ";
}

// ถ้าสั่งซื้อสำเร็จ ให้แสดงหน้ายืนยันแทนฟอร์ม
if (!empty($success_message)):
    ?>
        <div class="container my-5">
            <div class="alert alert-success text-center p-5 shadow-lg">
                <h1 class="display-4 text-success"><i class="bi bi-check-circle-fill"></i> ขอบคุณสำหรับการสั่งซื้อ!</h1>
                <p class="lead mt-3"><?= $success_message ?></p>
                <hr>
                <p>ร่วมกันสนับสนุนสินค้า Upcycled เพื่อโลกที่ยั่งยืน</p>
                <a href="<?= $base_url ?>index.php" class="btn btn-success btn-lg mt-3"><i class="bi bi-house-door"></i> กลับสู่หน้าหลัก</a>
            </div>
        </div>
    <?php
else: // แสดงฟอร์ม Checkout
    ?>

    <div class="container my-5">
        <h1 class="text-success mb-4"><i class="bi bi-credit-card-2-front-fill"></i> ดำเนินการชำระเงิน</h1>
    
        <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- ฟอร์มข้อมูลการจัดส่ง -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-info">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">1. ข้อมูลการจัดส่ง</h5>
                    </div>
                    <div class="card-body">
                        <form id="checkoutForm" action="" method="POST">
                            <div class="mb-3">
                                <label for="name" class="form-label">ชื่อ-นามสกุล ผู้รับ</label>
                                <input type="text" class="form-control" id="name" name="name" required value="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">อีเมลติดต่อ</label>
                                <input type="email" class="form-control" id="email" name="email" required value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>">
                                <div class="form-text">เราจะส่งใบเสร็จรับเงินไปที่อีเมลนี้</div>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
                                <input type="text" class="form-control" id="phone" name="phone" required placeholder="08xxxxxxxx">
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label">ที่อยู่สำหรับการจัดส่ง</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required placeholder="บ้านเลขที่, ถนน, ตำบล, อำเภอ, จังหวัด, รหัสไปรษณีย์"></textarea>
                            </div>
                        
                            <h5 class="mt-4">2. วิธีการชำระเงิน</h5>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="payment_cod" value="COD" checked>
                                <label class="form-check-label" for="payment_cod">
                                    ชำระเงินปลายทาง (Cash on Delivery - COD)
                                </label>
                            </div>
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="radio" name="payment_method" id="payment_transfer" value="Transfer" disabled>
                                <label class="form-check-label" for="payment_transfer">
                                    โอนเงิน/บัตรเครดิต (ไม่สามารถใช้งานได้ในตัวอย่างนี้)
                                </label>
                            </div>
                        
                            <input type="hidden" name="place_order" value="1">
                        </form>
                    </div>
                </div>
            </div>

            <!-- สรุปคำสั่งซื้อและปุ่มยืนยัน -->
            <div class="col-lg-4">
                <div class="card shadow-lg border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">3. ยืนยันคำสั่งซื้อ</h5>
                    </div>
                    <div class="card-body">
                        <p class="fw-bold mb-2">รายละเอียดสินค้า:</p>
                        <ul class="list-unstyled small mb-3 border-bottom pb-2">
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                    <li>
                                        <?= htmlspecialchars($item['name']) ?> 
                                        (x<?= $item['quantity'] ?>) 
                                        <span class="float-end">฿<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                    </li>
                            <?php endforeach; ?>
                        </ul>
                    
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">ราคารวม:</span>
                            <span class="fw-semibold">฿<?= number_format($cart_total, 2) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">ค่าจัดส่ง:</span>
                            <span class="fw-semibold text-warning">฿0.00 (ฟรี)</span>
                        </div>
                    
                        <div class="d-flex justify-content-between fs-3 fw-bolder text-danger border-top pt-3">
                            <span>ยอดชำระ:</span>
                            <span>฿<?= number_format($cart_total, 2) ?></span>
                        </div>
                    </div>
                    <div class="card-footer d-grid">
                        <!-- ปุ่มนี้จะ submit ฟอร์มที่อยู่ด้านซ้าย -->
                        <button type="submit" form="checkoutForm" class="btn btn-lg btn-danger">
                            <i class="bi bi-check2-circle"></i> ยืนยันและสั่งซื้อ
                        </button>
                    </div>
                </div>
            
                <a href="<?= $base_url ?>views/cart.php" class="btn btn-outline-secondary w-100 mt-3">
                    <i class="bi bi-arrow-left"></i> กลับไปแก้ไขตะกร้า
                </a>
            </div>
        </div>
    </div>

<?php
endif; // สิ้นสุดการแสดงฟอร์ม
include '../includes/footer.php';
?>