<?php
// ไฟล์: views/admin/dashboard.php

// 🚨 1. รวมไฟล์กำหนดบทบาท (Roles) เพื่อให้รู้จักค่าคงที่ ROLE_ADMIN และ ROLE_CUSTOMER, ROLE_MAKER
include '../../config/roles.php';

// กำหนดเส้นทาง
include '../../includes/header.php';
include '../../config/db_connect.php';

// 2. การตรวจสอบสิทธิ์ (Authorization Check)
// ⭐ สำคัญ: ตรวจสอบว่าผู้ใช้ล็อกอินแล้วและมีสิทธิ์เป็น Admin เท่านั้น
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != ROLE_ADMIN) {
    // ใช้ (?? 0) เพื่อป้องกันข้อผิดพลาด Undefined index หาก role_id หายไป

    // ตั้งค่าข้อความแจ้งเตือน
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    header("Location: " . $base_url . "views/login.php");
    exit();
}

// ----------------------------------------------------
// 🔑 PHP Logic: ดึงข้อมูลสถิติภาพรวม
// ----------------------------------------------------
$stats_data = [
    'total_revenue' => 0,
    'total_users' => 0,
    'total_products' => 0,
    'total_orders' => 0,
    // ใช้ Customer แทน User
    'customer_maker_count' => 0,
];

if ($conn) {
    try {
        // SQL Query เดียวเพื่อดึงสถิติภาพรวมทั้งหมด
        $sql_stats = "SELECT
                        (SELECT COUNT(user_id) FROM users) AS total_users,
                        (SELECT COUNT(product_id) FROM products) AS total_products,
                        (SELECT COUNT(order_id) FROM orders) AS total_orders,
                        (SELECT SUM(quantity * price) FROM order_items) AS total_revenue,
                        
                        -- ดึงจำนวนรวมของ Customer และ Maker (ใช้ ROLE_CUSTOMER และ ROLE_MAKER)
                        (SELECT COUNT(user_id) FROM users WHERE role_id IN (" . ROLE_CUSTOMER . ", " . ROLE_MAKER . ")) AS customer_maker_count";

        $result_stats = $conn->query($sql_stats);

        if ($result_stats && $result_stats->num_rows > 0) {
            $raw_stats = $result_stats->fetch_assoc();

            // จัดการค่า NULL เป็น 0 สำหรับการแสดงผล
            $stats_data['total_revenue'] = $raw_stats['total_revenue'] ?? 0;
            $stats_data['total_users'] = $raw_stats['total_users'] ?? 0;
            $stats_data['total_products'] = $raw_stats['total_products'] ?? 0;
            $stats_data['total_orders'] = $raw_stats['total_orders'] ?? 0;
            // ใช้ค่าที่แก้ไขแล้ว
            $stats_data['customer_maker_count'] = $raw_stats['customer_maker_count'] ?? 0;
        }
    } catch (Exception $e) {
        // จัดการข้อผิดพลาด
        error_log("Admin Dashboard Stats Error: " . $e->getMessage());
        $_SESSION['error'] = "⚠️ ไม่สามารถดึงข้อมูลสถิติภาพรวมได้ กรุณาตรวจสอบฐานข้อมูล";
    }
}
// ----------------------------------------------------
?>

<div class="container my-5">
    <h1 class="mb-4 text-success"><i class="bi bi-speedometer2"></i> Admin Dashboard 👑</h1>
    <p class="text-muted">ยินดีต้อนรับ, **<?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?>**
        นี่คือศูนย์กลางการจัดการระบบ Remake Market</p>

    <hr class="my-4">

    <h4>สถิติภาพรวม</h4>
    <div class="row">

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card text-white bg-success h-100 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase fw-bold">รายได้รวมของระบบ</h6>
                            <h3 class="display-5 fw-bold mb-0">
                                ฿<?= number_format($stats_data['total_revenue'], 2) ?>
                            </h3>
                        </div>
                        <i class="bi bi-currency-dollar display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card text-white bg-info h-100 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase fw-bold">ผู้ใช้งานทั้งหมด</h6>
                            <h3 class="display-5 fw-bold mb-0">
                                <?= number_format($stats_data['total_users']) ?>
                            </h3>
                        </div>
                        <i class="bi bi-people-fill display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card text-white bg-secondary h-100 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase fw-bold">จำนวน Customer & Maker</h6>
                            <h3 class="display-5 fw-bold mb-0">
                                <?= number_format($stats_data['customer_maker_count']) ?>
                            </h3>
                        </div>
                        <i class="bi bi-person-badge-fill display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card text-white bg-primary h-100 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase fw-bold">จำนวนสินค้า</h6>
                            <h3 class="display-5 fw-bold mb-0">
                                <?= number_format($stats_data['total_products']) ?>
                            </h3>
                        </div>
                        <i class="bi bi-box-fill display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card text-white bg-warning h-100 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase fw-bold">คำสั่งซื้อทั้งหมด</h6>
                            <h3 class="display-5 fw-bold mb-0">
                                <?= number_format($stats_data['total_orders']) ?>
                            </h3>
                        </div>
                        <i class="bi bi-clipboard-check display-4 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card bg-light h-100 shadow-sm border-0">
                <div class="card-body text-center d-flex align-items-center justify-content-center text-muted">
                    <i class="bi bi-graph-up me-2"></i> พื้นที่สำหรับกราฟ หรือสถิติอื่น ๆ
                </div>
            </div>
        </div>
    </div>
    <hr class="my-4">

    <h4 class="mb-3">การจัดการ Marketplace และสินค้า</h4>
    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-box-seam display-4 text-primary"></i>
                    <h5 class="card-title mt-3">จัดการสินค้าทั้งหมด</h5>
                    <p class="card-text text-muted">อนุมัติ/แก้ไข/ลบ รายการสินค้าที่ Maker เสนอ</p>
                    <a href="<?= $base_url ?>views/admin/manage_products.php"
                        class="btn btn-primary">เข้าสู่การจัดการ</a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <i class="bi bi-person-lines-fill display-4 text-info"></i>
                    <h5 class="card-title mt-3">จัดการผู้ใช้งาน</h5>
                    <p class="card-text text-muted">จัดการบัญชี Maker, Customer และ Admin</p>
                    <a href="<?= $base_url ?>views/admin/manage_users.php"
                        class="btn btn-info text-white">เข้าสู่การจัดการ</a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card text-center h-100 border-warning shadow">
                <div class="card-body">
                    <i class="bi bi-recycle display-4 text-warning"></i>
                    <h5 class="card-title mt-3">ข้อเสนอวัสดุใหม่</h5>
                    <p class="card-text text-muted">ตรวจสอบและดำเนินการกับข้อเสนอวัสดุที่ผู้ใช้ส่งมา</p>
                    <a href="<?= $base_url ?>views/admin/material_submissions.php"
                        class="btn btn-warning text-dark fw-bold">ตรวจสอบข้อเสนอ</a>
                </div>
            </div>
        </div>
    </div>

</div>

<?php
// 3. ปิดการเชื่อมต่อฐานข้อมูลและรวม Footer
if (isset($conn)) {
    $conn->close();
}
include '../../includes/footer.php';
?>