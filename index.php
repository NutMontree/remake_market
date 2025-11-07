<?php
// ไฟล์: views/index.php

// 1. รวม Header และเริ่มต้น Session ($base_url ถูกกำหนดที่นี่)
include 'includes/header.php';

// 2. รวมไฟล์เชื่อมต่อฐานข้อมูล
include 'config/db_connect.php';

// การกำหนดค่า default ใน header.php คือ ROLE_MAKER = 3
if (!defined('ROLE_MAKER')) {
    define('ROLE_MAKER', 3);
}

// ตรวจสอบสถานะการเชื่อมต่อฐานข้อมูล
$db_connected = true;
$db_status_message = '';

if ($conn->connect_error) {
    $db_connected = false;
    $db_status_message = "<div class='alert alert-danger'>⚠️ การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error . "</div>";
}

// 💡 การคำนวณข้อมูลรวมจากฐานข้อมูล (CO2, Waste, Pieces)
$total_pieces = 0;
$total_co2_reduction_kg = 0;
$total_waste_upcycled_kg = 0;

if ($db_connected) {
    // 1. ดึงจำนวนชิ้นงานที่ถูกสร้างสรรค์ (Pieces Created)
    $sql_pieces = "SELECT COUNT(product_id) AS total_pieces FROM products WHERE status = 'Active'";
    $result_pieces = $conn->query($sql_pieces);
    $total_pieces = ($result_pieces && $result_pieces->num_rows > 0) ? $result_pieces->fetch_assoc()['total_pieces'] : 0;

    // 2. คำนวณ CO2 และ Waste จากจำนวนชิ้นงาน (อิงจากสมมติฐาน)
    // สมมติ: 1 ผลิตภัณฑ์ upcycled ลดได้ 0.8 กิโลกรัม CO2
    $CO2_PER_PRODUCT_KG = 0.8;
    // สมมติ: 1 ผลิตภัณฑ์ upcycled ใช้ขยะ 2.5 กิโลกรัม
    $WASTE_PER_PRODUCT_KG = 2.5;

    $total_co2_reduction_kg = $total_pieces * $CO2_PER_PRODUCT_KG;
    $total_waste_upcycled_kg = $total_pieces * $WASTE_PER_PRODUCT_KG;
}

// แปลง CO2 เป็นตัน (1000 kg = 1 ton)
$total_co2_reduction_ton = $total_co2_reduction_kg / 1000;

// 💡 ข้อมูลข่าวสาร (จำลอง)
$articles = [
    [
        'title' => 'เทรนด์ Upcycle: เปลี่ยนขยะเป็นแฟชั่นรักษ์โลก',
        'summary' => 'สำรวจวิธีการที่นักออกแบบทั่วโลกนำขยะพลาสติกและเศษผ้าเหลือใช้มาสร้างสรรค์เป็นเสื้อผ้าและเครื่องประดับสุดล้ำค่า',
        'image' => 'news_fashion.jpg',
        'link' => '#',
        'icon' => 'bi bi-palette',
        'bg_color' => 'bg-info'
    ],
    [
        'title' => 'ขยะอิเล็กทรอนิกส์: โอกาสใหม่ของ Maker สาย Upcycle',
        'summary' => 'การนำแผงวงจรเก่า อะไหล่คอมพิวเตอร์ และสายไฟที่ไม่ใช้แล้ว มาดัดแปลงเป็นของใช้ในบ้านและงานศิลปะ',
        'image' => 'news_e-waste.jpg',
        'link' => '#',
        'icon' => 'bi bi-cpu',
        'bg_color' => 'bg-warning'
    ],
    [
        'title' => 'DIY Kit: สร้างสรรค์ชิ้นงานเองได้ที่บ้าน',
        'summary' => 'แนะนำชุด DIY ที่ช่วยให้คุณและครอบครัวสามารถร่วมกันลดขยะและสร้างของใช้ใหม่ด้วยมือคุณเอง',
        'image' => 'news_diy.jpg',
        'link' => '#',
        'icon' => 'bi bi-tools',
        'bg_color' => 'bg-success'
    ]
];
?>

<style>
    /* 🎨 สไตล์ที่ถูกเพิ่มเพื่อปรับปรุง UI/UX (เหมือนเดิม) */
    .co2-hero {
        background: linear-gradient(135deg, #198754, #28a745);
        color: white;
        padding: 40px 0;
        border-radius: 15px;
        margin-bottom: 30px;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    .co2-hero .display-5 {
        font-weight: 900;
        margin-bottom: 5px;
    }

    .co2-hero .row>div:nth-child(2) {
        border-left: 1px solid rgba(255, 255, 255, 0.3);
        border-right: 1px solid rgba(255, 255, 255, 0.3);
    }

    /* 💡 ปรับปรุง Card สินค้า (เหมือนเดิม) */
    .product-card {
        border: none;
        border-radius: 15px;
        overflow: hidden;
        background-color: #ffffff;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
    }

    .product-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 18px 35px rgba(0, 0, 0, 0.18) !important;
    }

    .card-img-top-custom {
        height: 250px;
        object-fit: cover;
        border-top-left-radius: 15px;
        border-top-right-radius: 15px;
    }

    /* 💡 สไตล์ที่เพิ่มสำหรับรูปโปรไฟล์ Maker (เหมือนเดิม) */
    .maker-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ddd;
        margin-right: 10px;
    }

    .maker-info {
        display: flex;
        align-items: center;
        margin-bottom: 5px;
        padding: 5px 0;
    }

    /* 💡 สไตล์สำหรับ Article Cards (เหมือนเดิม) */
    .article-card {
        border: none;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s;
        height: 100%;
    }

    .article-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
    }

    .article-icon {
        font-size: 2rem;
        padding: 10px;
        border-radius: 8px;
        color: white;
        margin-bottom: 15px;
        display: inline-block;
    }

    /* สไตล์สำหรับ Hero Section (เหมือนเดิม) */
    .upcycle-pitch {
        background-color: #f8f9fa;
        border-radius: 15px;
        padding: 40px;
        margin-top: 50px;
        margin-bottom: 50px;
        text-align: center;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    /* 💡 สไตล์สำหรับ Carbon Awareness Section (เหมือนเดิม) */
    .carbon-tip-card {
        background-color: #fff;
        border: 1px solid #e9ecef;
        border-radius: 10px;
        padding: 20px;
        height: 100%;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
        transition: box-shadow 0.3s;
    }

    .carbon-tip-card:hover {
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
    }

    .carbon-icon {
        font-size: 1.5rem;
        color: #198754;
    }
</style>

<main>
    <div class="container my-5">
        <h1 class="text-success fw-bold mb-4">ยินดีต้อนรับสู่ Remake Market!</h1>
        <p class="lead text-muted">แหล่งรวมสินค้า Upcycled และ DIY Kit จาก Maker ผู้สร้างสรรค์</p>

        <?php if (!$db_connected): ?>
            <?php echo $db_status_message; ?>
        <?php else: ?>

            <div class="co2-hero text-center mt-5">
                <div class="container">
                    <p class="h4 mb-4 fw-light"><i class="bi bi-heart-fill me-2 text-warning"></i>
                        ผลกระทบเชิงบวกโดยรวมจากชุมชนของเรา</p>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <h1 class="display-5 fw-bold text-white">
                                <?= number_format($total_waste_upcycled_kg, 0) ?> kg
                            </h1>
                            <p class="h5">ขยะที่ถูก Upcycle</p>
                        </div>

                        <div class="col-md-4 mb-3">
                            <h1 class="display-5 fw-bold text-white">
                                <?= number_format($total_pieces, 0) ?> ชิ้น
                            </h1>
                            <p class="h5">ชิ้นงานที่ถูกสร้างสรรค์</p>
                        </div>

                        <div class="col-md-4 mb-3">
                            <h1 class="display-5 fw-bold text-white">
                                <?= number_format($total_co2_reduction_ton, 3) ?> ตัน CO2
                            </h1>
                            <p class="h5">ลดการปล่อยคาร์บอนแล้ว</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="upcycle-pitch">
                <h2 class="fw-bold text-primary mb-4"><i class="bi bi-recycle me-2"></i> ทำไมต้อง Upcycle?</h2>
                <div class="row text-start">
                    <div class="col-md-6 mb-3">
                        <h5 class="fw-bold text-dark"><i class="bi bi-tree me-2 text-success"></i> ลดภาระให้โลก</h5>
                        <p class="text-muted">การ **Upcycle** เป็นการสร้างสรรค์สิ่งใหม่จากวัสดุที่ไม่ใช้แล้ว
                            ซึ่งช่วยลดปริมาณขยะที่ต้องส่งไปฝังกลบ ลดการใช้ทรัพยากรใหม่
                            และลดการปล่อยก๊าซคาร์บอนไดออกไซด์จากการผลิต</p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h5 class="fw-bold text-dark"><i class="bi bi-lightbulb me-2 text-warning"></i>
                            เพิ่มมูลค่าและความคิดสร้างสรรค์</h5>
                        <p class="text-muted">ชิ้นงาน Upcycled มักจะมีเอกลักษณ์เฉพาะตัว มีเรื่องราวเบื้องหลังวัสดุ
                            และมีมูลค่าสูงกว่าการนำไปรีไซเคิล (Recycle) ทั่วไป เป็นการเปลี่ยนขยะให้เป็นงานศิลปะ </p>
                    </div>
                </div>
            </div>

            <h2 class="mt-5 mb-4 text-dark"><i class="bi bi-stars me-2 text-warning"></i> สินค้า Upcycled แนะนำล่าสุด</h2>

            <div class="row row-cols-1 row-cols-md-3 g-4">
                <?php
                // ดึงสินค้าแนะนำ 3 ชิ้น พร้อม JOIN เพื่อดึงข้อมูล Maker
                $sql = "SELECT
                            p.product_id, p.name, p.price, p.product_image, p.maker_id,
                            u.profile_image, u.username
                        FROM products p
                        JOIN users u ON p.maker_id = u.user_id
                        WHERE p.status = 'Active'
                        ORDER BY p.created_at DESC
                        LIMIT 3";

                $result = $conn->query($sql);

                if ($result && $result->num_rows > 0):
                    while ($product = $result->fetch_assoc()):
                        // จัดการรูปสินค้า (Product Image)
                        $image_name = htmlspecialchars($product['product_image'] ?? 'placeholder.png');
                        $image_file_clean = str_replace('\\', '/', $image_name);
                        $image_path = $base_url . 'assets/images/products/' . $image_file_clean;

                        // 💡 ส่วนแก้ไข: จัดการรูปโปรไฟล์ Maker (Maker Avatar) ให้ใช้ 'placeholder_profile.png' ตาม Error ที่ได้รับ
                        $maker_image = htmlspecialchars($product['profile_image'] ?? '');
                        if (empty($maker_image)) {
                            $maker_image = 'placeholder_profile.png'; // <--- เปลี่ยนมาใช้ชื่อนี้
                        }
                        $maker_image_path = $base_url . 'assets/images/profiles/' . str_replace('\\', '/', $maker_image);
                        $maker_username = htmlspecialchars($product['username'] ?? 'ไม่ระบุ');
                        ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm product-card">
                                <img src="<?= $image_path ?>" class="card-img-top card-img-top-custom"
                                    alt="<?= htmlspecialchars($product['name']) ?>">
                                <div class="card-body d-flex flex-column">

                                    <div class="maker-info">
                                        <img src="<?= $maker_image_path ?>" class="maker-avatar"
                                            alt="Profile of <?= $maker_username ?>">
                                        <small class="text-muted">โดย: **<?= $maker_username ?>**</small>
                                    </div>
                                    <h5 class="card-title text-dark fw-bold"><?= htmlspecialchars($product['name']) ?></h5>
                                    <p class="text-success fw-bold h5 mt-auto">฿<?= number_format($product['price'], 2) ?></p>
                                    <a href="<?= $base_url ?>views/product_detail.php?id=<?= $product['product_id'] ?>"
                                        class="btn btn-card-detail mt-2">
                                        <i class="bi bi-eye"></i> ดูรายละเอียด
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php
                    endwhile;
                else:
                    ?>
                    <div class="col-12">
                        <p class="alert alert-info text-center">🎉 ตอนนี้ยังไม่มีสินค้าแนะนำ รอ Maker มาอัปโหลดสินค้าชิ้นแรก!
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($result && $result->num_rows > 0): ?>
                <div class="text-center mt-5 mb-5">
                    <a href="<?= $base_url ?>views/marketplace.php" class="btn btn-lg btn-success shadow">
                        <i class="bi bi-shop me-2"></i> **ดูสินค้า Upcycled ทั้งหมด**
                    </a>
                </div>
            <?php endif; ?>

            <hr class="my-5">
            <h2 class="mb-4 fw-bold text-dark"><i class="bi bi-newspaper me-2 text-info"></i> ข่าวสารและบทความ Upcycle</h2>

            <div class="row row-cols-1 row-cols-md-3 g-4 mb-5">
                <?php foreach ($articles as $article): ?>
                    <div class="col">
                        <div class="card article-card h-100">
                            <div class="card-body">
                                <span class="article-icon <?= $article['bg_color'] ?>"><i
                                        class="<?= $article['icon'] ?>"></i></span>
                                <h5 class="card-title fw-bold text-dark"><?= $article['title'] ?></h5>
                                <p class="card-text text-muted"><?= $article['summary'] ?></p>
                                <a href="<?= $article['link'] ?>" class="btn btn-sm btn-outline-secondary mt-auto">อ่านต่อ <i
                                        class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <hr class="my-5">
            <h2 class="mb-4 fw-bold text-dark"><i class="bi bi-flower1 me-2 text-success"></i> ลด Carbon Footprint เริ่มง่าย
                ๆ ที่คุณ</h2>
            <p class="lead text-muted mb-4">การเปลี่ยนแปลงสภาพภูมิอากาศเกิดจากพวกเราทุกคน
                และเราทุกคนสามารถเป็นส่วนหนึ่งของการแก้ไขได้</p>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4 mb-5">

                <div class="col">
                    <div class="carbon-tip-card">
                        <i class="bi bi-lightning-charge carbon-icon me-2"></i>
                        <h5 class="fw-bold mt-2">ประหยัดพลังงานในบ้าน</h5>
                        <ul class="list-unstyled small mt-3">
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> ปิดสวิตช์ไฟ/ถอดปลั๊กเมื่อไม่ใช้
                            </li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> เปลี่ยนเป็นหลอดไฟ **LED**</li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> ใช้เครื่องใช้ไฟฟ้าเบอร์ 5</li>
                        </ul>
                    </div>
                </div>

                <div class="col">
                    <div class="carbon-tip-card">
                        <i class="bi bi-bus-front carbon-icon me-2"></i>
                        <h5 class="fw-bold mt-2">เดินทางอย่างชาญฉลาด</h5>
                        <ul class="list-unstyled small mt-3">
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> ใช้ขนส่งสาธารณะ</li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> เดินหรือปั่นจักรยานในระยะใกล้</li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> **Car Pool**
                                (ไปทางเดียวกันไปด้วยกัน)</li>
                        </ul>
                    </div>
                </div>

                <div class="col">
                    <div class="carbon-tip-card">
                        <i class="bi bi-basket carbon-icon me-2"></i>
                        <h5 class="fw-bold mt-2">บริโภคอย่างยั่งยืน</h5>
                        <ul class="list-unstyled small mt-3">
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> พกถุงผ้า/แก้วน้ำส่วนตัว</li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> ลดการบริโภคเนื้อสัตว์ใหญ่</li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> ซื้อสินค้า **Upcycled** และรีฟิล
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="col">
                    <div class="carbon-tip-card">
                        <i class="bi bi-trash carbon-icon me-2"></i>
                        <h5 class="fw-bold mt-2">จัดการขยะอย่างดี</h5>
                        <ul class="list-unstyled small mt-3">
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> **แยกขยะ** ก่อนทิ้งทุกครั้ง</li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> ลดขยะเศษอาหาร</li>
                            <li><i class="bi bi-check-circle-fill me-2 text-success"></i> ปลูกต้นไม้เพื่อ **ดูดซับคาร์บอน**
                            </li>
                        </ul>
                    </div>
                </div>

            </div>
        <?php endif; ?>

    </div>
</main>

<?php
// ปิดการเชื่อมต่อฐานข้อมูล (ถ้าเปิดอยู่)
if ($db_connected && isset($conn)) {
    $conn->close();
}

// รวม Footer
include 'includes/footer.php';
?>