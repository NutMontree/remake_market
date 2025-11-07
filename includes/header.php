<?php
// ไฟล์: includes/header.php

// 🚨 ต้องเป็นบรรทัดแรกสุดเพื่อป้องกันปัญหา Headers already sent
ob_start();

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Base URL definition
$base_url = "http://localhost/remake_market/";

// 🚨 แก้ไขพาธ: ใช้ __DIR__ เพื่อให้แน่ใจว่าพาธถูกต้องเสมอ
include __DIR__ . '/../config/roles.php';

// User session status
$is_logged_in = isset($_SESSION['user_id']);
$user_role_id = $_SESSION['role_id'] ?? 0;
$user_username = $_SESSION['username'] ?? 'Guest';
// 💡 เพิ่มการดึงชื่อไฟล์รูปโปรไฟล์จาก Session
$user_profile_image = $_SESSION['profile_image'] ?? 'placeholder_profile.png';
// ตรวจสอบบทบาท
$is_maker = ($user_role_id == (defined('ROLE_MAKER') ? ROLE_MAKER : 3));
$is_admin = ($user_role_id == (defined('ROLE_ADMIN') ? ROLE_ADMIN : 1));

// Calculate cart item count (ใช้สำหรับแสดงผล icon ตะกร้า)
$cart_item_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    // ต้องวนลูปเพื่อนับจำนวนสินค้าทั้งหมดในตะกร้า (ไม่ใช่จำนวนชนิดสินค้า)
    foreach ($_SESSION['cart'] as $item) {
        $cart_item_count += ($item['quantity'] ?? 1);
    }
}

// Flash Message Handling
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remake Market | แหล่งรวมสินค้า Upcycled</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <style>
        body {
            background-color: #f7f9f7;
            font-family: 'Arial', sans-serif;
        }

        .navbar-brand {
            font-weight: 700;
            color: #198754 !important;
            /* Green for environmental theme */
        }

        .nav-link.active,
        .nav-link:hover {
            color: #20c997 !important;
            /* Light green hover effect */
        }

        .cart-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            padding: 3px 6px;
            border-radius: 50%;
            background-color: #dc3545;
            /* Red */
            color: white;
            font-size: 0.75rem;
            font-weight: bold;
        }

        .profile-img-sm {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            /* เพื่อให้รูปเต็มวงกลม */
            margin-right: 5px;
            border: 1px solid rgba(0, 0, 0, 0.1);
        }


        /* Style adjustments for small screens */
        @media (max-width: 991px) {
            .navbar-collapse .d-flex {
                flex-direction: column;
                align-items: stretch !important;
                margin-top: 10px;
            }

            .navbar-collapse .d-flex .btn,
            .navbar-collapse .dropdown {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?= $base_url ?>index.php">
                <i class="bi bi-recycle text-success"></i> Remake Market
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_url ?>views/products.php">
                            <i class="bi bi-bag"></i> Marketplace
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_url ?>views/submit_material.php">
                            <i class="bi bi-check-circle-fill"></i> ส่งข้อเสนอวัสดุ
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base_url ?>views/about.php">
                            <i class="bi bi-info-circle"></i> เกี่ยวกับเรา
                        </a>
                    </li>

                    <?php if ($is_maker): ?>
                        <li class="nav-item">
                            <a class="nav-link text-success fw-bold"
                                href="<?= $base_url ?>views/maker_dashboard/manage_products.php">
                                <i class="bi bi-shop"></i> **สินค้าของฉัน**
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($is_admin): ?>
                        <li class="nav-item">
                            <a class="nav-link text-primary fw-bold" href="<?= $base_url ?>views\admin\dashboard.php">
                                <i class="bi bi-shield-lock"></i> **Admin Panel**
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center">

                    <a href="<?= $base_url ?>views/cart.php" class="btn btn-outline-success position-relative me-3"
                        aria-label="ตะกร้าสินค้า">
                        <i class="bi bi-cart3 fs-5"></i>
                        <?php if ($cart_item_count > 0): ?>
                            <span class="cart-badge top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?= $cart_item_count ?>
                                <span class="visually-hidden">items in cart</span>
                            </span>
                        <?php endif; ?>
                    </a>

                    <?php if ($is_logged_in): ?>
                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle **d-flex align-items-center**" type="button"
                                id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">

                                <img src="<?= $base_url ?>assets/images/profiles/<?= htmlspecialchars($user_profile_image) ?>"
                                    class="profile-img-sm me-1">

                                <?= htmlspecialchars($user_username) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <li><a class="dropdown-item" href="<?= $base_url ?>views/profile.php"><i
                                            class="bi bi-gear"></i> จัดการโปรไฟล์</a></li>
                                <?php if ($is_maker): ?>
                                    <li><a class="dropdown-item text-success fw-bold"
                                            href="<?= $base_url ?>views/maker_dashboard/manage_products.php"><i
                                                class="bi bi-shop"></i> จัดการสินค้าของฉัน</a></li>
                                <?php endif; ?>
                                <?php if ($is_admin): ?>
                                    <li><a class="dropdown-item text-primary fw-bold"
                                            href="<?= $base_url ?>views/admin/manage_products.php"><i
                                                class="bi bi-shield-lock"></i>Admin Dashboard</a></li>
                                <?php endif; ?>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-danger"
                                        href="<?= $base_url ?>controllers/Auth/logout.php"><i
                                            class="bi bi-box-arrow-right"></i> ออกจากระบบ</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= $base_url ?>views/login.php" class="btn btn-outline-primary me-2"><i
                                class="bi bi-box-arrow-in-right"></i> เข้าสู่ระบบ</a>
                        <a href="<?= $base_url ?>views/register.php" class="btn btn-primary">ลงทะเบียน</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-3">
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill"></i> **สำเร็จ!** <?= htmlspecialchars($success_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i> **ข้อผิดพลาด!** <?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    </div>

</body>

</html>