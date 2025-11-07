<?php
// ไฟล์: views/maker_dashboard/add_product.php (ฉบับสมบูรณ์พร้อม Modal และ JS)

// 1. ตรวจสอบสถานะและเริ่มต้น Session (ถ้ายังไม่เริ่ม)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = "http://localhost/remake_market/";

// รวม Header
include '../../includes/header.php';

// **1.1. เรียกใช้ JavaScript สำหรับคำนวณ Carbon Footprint**
?>
<script src="<?= $base_url ?>assets/js/carbon_calculator.js" defer></script>
<?php

// 2. ตรวจสอบสิทธิ์ (ต้องเป็น Maker เท่านั้น)
require_once '../../config/roles.php';
$required_role_id = defined('ROLE_MAKER') ? ROLE_MAKER : 2;

if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != $required_role_id) {
    $_SESSION['alert_message'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    $_SESSION['alert_type'] = "danger";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

// 3. เชื่อมต่อฐานข้อมูลและดึง Category
include '../../config/db_connect.php';
$db_connected = true;
$categories = [];

if ($conn->connect_error) {
    $_SESSION['alert_message'] = "⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error;
    $_SESSION['alert_type'] = "danger";
    $db_connected = false;
}

if ($db_connected) {
    // ดึง Category ใน add_product.php
    $cat_result = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");
    if ($cat_result !== false) {
        while ($row = $cat_result->fetch_assoc()) {
            $categories[] = $row;
        }
    } else {
        $_SESSION['alert_message'] = "❌ Error ในการดึงข้อมูลหมวดหมู่: " . $conn->error;
        $_SESSION['alert_type'] = "danger";
    }
}
?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="text-warning mb-4"><i class="bi bi-shop"></i> เพิ่มสินค้า Upcycled ใหม่</h1>
            <p class="text-muted">กรุณากรอกรายละเอียดสินค้าให้ครบถ้วนเพื่อแสดงใน Marketplace</p>

            <?php
            if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['error']);
                    unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif;

            if (isset($_SESSION['alert_message']) && $_SESSION['alert_type'] == 'danger'): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['alert_message']);
                    unset($_SESSION['alert_message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-lg">
                <div class="card-body p-4">

                    <form action="<?= $base_url ?>controllers/Maker/ProductController.php" method="POST"
                        enctype="multipart/form-data">
                        <input type="hidden" name="action" value="create">

                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">ชื่อสินค้า (Product Name)</label>
                            <input type="text" class="form-control" id="name" name="name" required maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">คำอธิบายสินค้า</label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                required></textarea>
                            <small class="text-muted">อธิบายแนวคิด, วัสดุตั้งต้น, และเรื่องราวของสินค้า Upcycled
                                ชิ้นนี้</small>
                        </div>

                        <div class="mb-3">
                            <label for="category_id" class="form-label fw-bold">หมวดหมู่สินค้า</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="" disabled selected>--- กรุณาเลือกหมวดหมู่ ---</option>
                                <?php
                                // วนลูปแสดงรายการหมวดหมู่
                                if ($db_connected):
                                    foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['category_id'] ?>">
                                            <?= htmlspecialchars($cat['category_name']) ?>
                                        </option>
                                    <?php endforeach;
                                endif; ?>
                            </select>
                            <small class="text-danger">🚨 กรุณาเลือกหมวดหมู่ เพื่อผ่านการตรวจสอบใน Controller</small>
                        </div>

                        <div class="row">
                            <div class="col-12 col-md-6 mb-3">
                                <label for="price" class="form-label fw-bold">ราคา (฿)</label>
                                <input type="number" step="0.01" min="1" class="form-control" id="price" name="price"
                                    required>
                            </div>

                            <div class="col-12 col-md-6 mb-3">
                                <label for="stock_quantity" class="form-label fw-bold">จำนวนสต็อก</label>
                                <input type="number" min="0" class="form-control" id="stock_quantity"
                                    name="stock_quantity" required>
                            </div>
                        </div>

                        <h5 class="fw-bold mt-4 text-primary">
                            <i class="bi bi-calculator"></i> เครื่องมือคำนวณ Carbon Credit เบื้องต้น
                            <button type="button" class="btn btn-sm btn-outline-info rounded-circle ms-2"
                                data-bs-toggle="modal" data-bs-target="#carbonFootprintModal" title="คำอธิบายการคำนวณ">
                                <i class="bi bi-question-circle-fill"></i>
                            </button>
                        </h5>
                        <p class="small text-muted">กรอกข้อมูลวัตถุดิบและพลังงาน เพื่อคำนวณ Carbon Credit
                            (คาร์บอนที่ช่วยลดได้) โดยประมาณ</p>

                        <div class="row bg-light p-3 rounded mb-3 border">
                            <div class="col-12 col-md-6 mb-3">
                                <label for="material_factor" class="form-label fw-bold">ประเภทวัสดุ Upcycled
                                    หลัก</label>
                                <select class="form-select" id="material_factor" required>
                                    <option value="plastic_pet">พลาสติก (PET, HDPE)</option>
                                    <option value="rubber_tire">ยางรถยนต์/ยางสังเคราะห์</option>
                                    <option value="fabric_cotton">ผ้า/สิ่งทอ</option>
                                    <option value="metal_aluminum">โลหะ/อะลูมิเนียม</option>
                                    <option value="paper_carton">กระดาษ/กล่อง</option>
                                    <option value="glass">แก้ว</option>
                                    <option value="other">อื่น ๆ</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-6 mb-3">
                                <label for="material_weight" class="form-label fw-bold">น้ำหนักวัสดุ Upcycled (ต่อ 1
                                    ชิ้น) (kg)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="material_weight"
                                    value="0.50" required>
                            </div>

                            <div class="col-12 mb-3">
                                <label for="actual_emission" class="form-label fw-bold">การปล่อยคาร์บอนจริง
                                    (พลังงานในการผลิต/ขนส่ง) (kgCO2e)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="actual_emission"
                                    value="0.00" required>
                                <small class="text-muted">ค่านี้จะถูกนำมาลบออกจากคาร์บอนที่หลีกเลี่ยงได้</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="carbon_footprint" class="form-label fw-bold text-success"><i
                                    class="bi bi-tree-fill"></i> Carbon Credit สุทธิ (kgCO2e)</label>

                            <input type="number" step="0.01" min="0" class="form-control border-success fw-bolder"
                                id="carbon_footprint" name="carbon_footprint" value="0.00" readonly required>

                            <small id="avoided_emission_display" class="d-block mt-1 text-info fw-semibold">
                                คาร์บอนที่หลีกเลี่ยงได้โดยประมาณ: 0.00 kgCO2e
                            </small>
                            <small class="text-danger">**หมายเหตุ:** ค่านี้ถูกคำนวณอัตโนมัติและจะถูกบันทึก</small>
                        </div>


                        <div class="mb-4">
                            <label for="product_image" class="form-label fw-bold">รูปภาพสินค้า (JPG, PNG)</label>
                            <input class="form-control" type="file" id="product_image" name="product_image"
                                accept="image/jpeg,image/png" required>
                            <small class="text-muted">ขนาดแนะนำ: ไม่เกิน 2MB, อัตราส่วน 1:1</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">สถานะสินค้า</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="status_active"
                                    value="Active" checked>
                                <label class="form-check-label text-success fw-bold" for="status_active">
                                    Active (พร้อมขายทันที)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="status_draft"
                                    value="Draft">
                                <label class="form-check-label text-warning fw-bold" for="status_draft">
                                    Draft (ฉบับร่าง, ยังไม่แสดงใน Marketplace)
                                </label>
                            </div>
                        </div>

                        <hr>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-warning btn-lg">
                                <i class="bi bi-upload"></i> บันทึกและเพิ่มสินค้า
                            </button>
                            <a href="<?= $base_url ?>views/maker_dashboard.php" class="btn btn-outline-secondary">
                                ยกเลิก / กลับไปหน้าแดชบอร์ด
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="carbonFootprintModal" tabindex="-1" aria-labelledby="carbonFootprintModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="carbonFootprintModalLabel"><i class="bi bi-tree-fill me-2"></i>
                    คู่มือการคำนวณ Carbon Credit สุทธิ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <p>ค่า **Carbon Credit สุทธิ (Net $\text{kgCO}_2\text{e}$)** คือปริมาณก๊าซคาร์บอนที่สินค้า Upcycled
                    ของคุณช่วยลดได้ โดยคำนวณจาก:</p>

                <blockquote class="blockquote bg-light p-3 rounded border-start border-4 border-success">
                    $$\text{Carbon Credit สุทธิ} = \text{คาร์บอนที่หลีกเลี่ยงได้} - \text{คาร์บอนที่ปล่อยจริง}$$
                </blockquote>

                <hr>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <h6 class="text-success"><i class="bi bi-arrow-down-circle me-1"></i> 1. คาร์บอนที่หลีกเลี่ยงได้
                            (Avoided Emission)</h6>
                        <p class="small">คือคาร์บอนที่ **ไม่ต้อง** ปล่อยออกมาจากการผลิตวัสดุใหม่</p>
                        <ul>
                            <li>คำนวณจาก **น้ำหนักวัสดุ Upcycled** คูณด้วย **Emission Factor** ของวัสดุใหม่ที่ถูกทดแทน
                            </li>
                            <li>ยิ่งวัสดุ Upcycled มีน้ำหนักมาก ยิ่งมีค่า Avoided Emission สูง</li>
                        </ul>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h6 class="text-danger"><i class="bi bi-arrow-up-circle me-1"></i> 2. คาร์บอนที่ปล่อยจริง
                            (Actual Emission)</h6>
                        <p class="small">คือคาร์บอนที่เกิดขึ้น **จริง** ในขั้นตอนการแปรรูปวัสดุ</p>
                        <ul>
                            <li>**พลังงาน:** การใช้ไฟฟ้า (จักรเย็บผ้า, เครื่องตัด) หรือเชื้อเพลิงในการผลิต</li>
                            <li>**ขนส่ง:** การขับรถไปรับเศษวัสดุ (หากมีระยะทางไกล)</li>
                            <li>**วัสดุใหม่:** คาร์บอนจากการผลิตวัสดุใหม่ที่ต้องซื้อเพิ่ม (เช่น ซิป, ด้าย, กาว)</li>
                        </ul>
                        <p class="text-muted small">💡 **ข้อแนะนำ:** หากข้อมูลการใช้พลังงานน้อยมากจนมีผลกระทบต่ำ
                            คุณสามารถเริ่มต้นด้วยการกรอกค่า **0.00** ได้</p>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
<?php
// 4. ปิดการเชื่อมต่อฐานข้อมูล
if (isset($conn) && $db_connected) {
    $conn->close();
}
include '../../includes/footer.php';
?>