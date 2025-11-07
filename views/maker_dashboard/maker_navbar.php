<?php
// ไฟล์: views/maker_dashboard/maker_navbar.php
// ใช้ตัวแปร $base_url ที่มาจากไฟล์หลัก

// ตรวจสอบให้แน่ใจว่าตัวแปรเหล่านี้ถูกกำหนดไว้ในไฟล์หลักที่เรียกใช้งาน
$current_page = basename($_SERVER['PHP_SELF']);
$maker_name = $_SESSION['username'] ?? 'Maker';
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand text-warning fw-bold" href="<?= $base_url ?>views/maker_dashboard.php">
            <i class="bi bi-tools"></i> Maker Space
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#makerNav" aria-controls="makerNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="makerNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'manage_products.php') ? 'active' : '' ?>" 
                       href="<?= $base_url ?>views/maker_dashboard/manage_products.php">
                        <i class="bi bi-box-seam"></i> จัดการสินค้า
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'add_product.php') ? 'active' : '' ?>" 
                       href="<?= $base_url ?>views/maker_dashboard/add_product.php">
                        <i class="bi bi-plus-circle"></i> เพิ่มสินค้า
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link" href="#"><i class="bi bi-truck"></i> คำสั่งซื้อ</a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link" href="#"><i class="bi bi-recycle"></i> วัสดุเหลือใช้</a>
                </li>

            </ul>
            
            <div class="d-flex">
                <span class="navbar-text me-3 text-light">
                    ยินดีต้อนรับ, **<?= htmlspecialchars($maker_name) ?>**
                </span>
                <a class="btn btn-outline-danger" href="<?= $base_url ?>logout.php">
                    <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
                </a>
            </div>
        </div>
    </div>
</nav>