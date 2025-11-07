<?php
/**
 * File: views/about.php
 * Path: views/about.php
 * Description: หน้าเกี่ยวกับเรา (About Us) สำหรับ Remake Market
 */

// 1. รวม Header และเริ่มต้น Session
include '../includes/header.php';
// สมมติ: $base_url ถูกกำหนดแล้วใน header.php
?>

<style>
    /* -------------------------------------------------------------------------- */
    /* สไตล์เพิ่มเติมสำหรับหน้า About Us */
    /* -------------------------------------------------------------------------- */
    .about-header {
        /* ใช้ Gradient แทนสีพื้นหลังเรียบ */
        background: linear-gradient(135deg, #198754, #28a745);
        padding: 60px 0;
        border-bottom: 5px solid #145e3c;
        /* เข้มขึ้นเล็กน้อยเพื่อแยกส่วน */
    }

    .vision-card {
        background-color: #ffffff;
        padding: 30px;
        border-radius: 15px;
        /* โค้งมนมากขึ้น */
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        /* เงาเข้มขึ้น */
        transition: transform 0.3s, box-shadow 0.3s;
    }

    .vision-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
    }

    .mission-item {
        margin-bottom: 20px;
        padding: 20px;
        border-left: 5px solid #ffc107;
        /* สีเหลือง */
        background-color: #fffaf0;
        /* สีเหลืองอ่อน */
        border-radius: 8px;
        /* โค้งมน */
    }

    .upcycle-quote {
        font-style: italic;
        border-left: 5px solid #0d6efd;
        /* สีน้ำเงิน */
        padding-left: 25px;
        margin-top: 30px;
        color: #495057;
        font-size: 1.15rem;
        /* ตัวอักษรใหญ่ขึ้น */
    }
</style>

<main>
    <div class="about-header text-center text-white">
        <div class="container">
            <h1 class="display-3 fw-bolder mb-3"><i class="bi bi-info-circle-fill me-2"></i> เกี่ยวกับ Remake
                Market</h1>
            <p class="lead" style="text-shadow: 0 1px 3px rgba(0,0,0,0.3);">
                Remake Market คือตลาดออนไลน์ที่มุ่งมั่นในการขับเคลื่อน**เศรษฐกิจหมุนเวียน (Circular Economy)**
                ผ่านการสร้างสรรค์สินค้า Upcycled ที่มีคุณภาพและมีเอกลักษณ์
            </p>
        </div>
    </div>

    <div class="container my-5 py-4">

        <div class="row mb-5 justify-content-center">
            <div class="col-lg-10">
                <div class="vision-card text-center">
                    <h2 class="fw-bold text-primary mb-3"><i class="bi bi-eye-fill me-2"></i> วิสัยทัศน์ของเรา</h2>
                    <p class="h5 mb-0 text-dark">
                        เราต้องการเป็นแพลตฟอร์มชั้นนำที่เชื่อมโยง**ผู้ผลิต (Makers)** ผู้มีพรสวรรค์ในการเปลี่ยน
                        "ขยะ" ให้เป็น "**สมบัติ**" เข้ากับผู้บริโภคที่ใส่ใจสิ่งแวดล้อมและชื่นชมงานฝีมือที่มีเรื่องราว
                    </p>
                </div>
            </div>
        </div>

        <hr class="my-5">

        <h2 class="fw-bold text-success mb-5 text-center"><i class="bi bi-flag-fill me-3"></i> พันธกิจหลัก</h2>
        <div class="row row-cols-1 row-cols-md-3 g-4 mb-5">
            <div class="col">
                <div class="mission-item h-100 shadow-sm">
                    <h4 class="fw-bold text-info"><i class="bi bi-person-fill-gear me-2"></i> ส่งเสริม Makers
                    </h4>
                    <p class="text-muted">สนับสนุนผู้ผลิตอิสระให้มีช่องทางจำหน่ายสินค้า Upcycled อย่างยั่งยืน
                        เพื่อสร้างรายได้และแรงบันดาลใจจากงานฝีมือ</p>
                </div>
            </div>
            <div class="col">
                <div class="mission-item h-100 shadow-sm">
                    <h4 class="fw-bold text-warning"><i class="bi bi-trash-fill me-2"></i> ลดปริมาณขยะ</h4>
                    <p class="text-muted">ช่วยลดปริมาณวัสดุที่ต้องถูกนำไปทิ้งโดยการให้ชีวิตใหม่แก่วัสดุเหลือใช้
                        ลดภาระต่อสิ่งแวดล้อม และลดการใช้ทรัพยากรใหม่</p>
                </div>
            </div>
            <div class="col">
                <div class="mission-item h-100 shadow-sm">
                    <h4 class="fw-bold text-success"><i class="bi bi-people-fill me-2"></i> สร้างความตระหนัก
                    </h4>
                    <p class="text-muted">ผลักดันให้เกิดการบริโภคอย่างมีความรับผิดชอบในสังคม
                        และสร้างวัฒนธรรมที่เห็นคุณค่าของวัสดุและงานทำมือที่มีความหมาย</p>
                </div>
            </div>
        </div>

        <div class="p-4 p-md-5 bg-light rounded-3 mb-5 border border-2 border-warning">
            <div class="container-fluid py-3">
                <h2 class="fw-bold text-dark mb-4"><i class="bi bi-lightbulb-fill me-2 text-warning"></i> Upcycling
                    คืออะไร?</h2>
                <p class="col-md-11 fs-5 text-muted">
                    **Upcycling** คือกระบวนการเปลี่ยนวัสดุเหลือใช้หรือผลิตภัณฑ์ที่ไม่ได้ใช้งานแล้ว
                    ให้กลายเป็นผลิตภัณฑ์ใหม่ที่มีคุณภาพหรือมีคุณค่าทางสิ่งแวดล้อมสูงกว่าเดิม
                    สินค้าทุกชิ้นบน Remake Market จึงเป็นงานศิลปะที่มีความรับผิดชอบต่อโลก
                </p>
                <blockquote class="upcycle-quote">
                    "เราไม่ได้ขายแค่สินค้า แต่เราขาย **'เรื่องราว'** ของการให้ชีวิตใหม่แก่วัสดุที่ถูกทิ้ง"
                </blockquote>
            </div>
        </div>

        <h2 class="fw-bold text-info mb-4 text-center"><i class="bi bi-headset me-2"></i> ช่องทางการติดต่อ</h2>
        <p class="text-center text-muted mb-4">
            หากคุณมีข้อสงสัย, ต้องการเข้าร่วมเป็น Maker, หรือให้คำแนะนำใด ๆ สามารถติดต่อเราได้ตามช่องทางด้านล่าง
        </p>

        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <ul class="list-group list-group-flush shadow">
                    <li class="list-group-item fs-5"><i class="bi bi-envelope-fill me-3 text-danger"></i> **Email:**
                        contact@remakemarket.com</li>
                    <li class="list-group-item fs-5"><i class="bi bi-telephone-fill me-3 text-secondary"></i>
                        **โทรศัพท์:** 0xx-xxx-xxxx</li>
                    <li class="list-group-item fs-5"><i class="bi bi-facebook me-3 text-primary"></i> **Facebook:**
                        RemakeMarketTH</li>
                </ul>
            </div>
        </div>

    </div>
</main>

<?php
// 3. รวม Footer
include '../includes/footer.php';
?>