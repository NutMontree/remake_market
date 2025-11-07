<?php
// ไฟล์: views/submit_material.php
include '../includes/header.php';
require_once '../config/db_connect.php';

// 🚨 1. ตรวจสอบว่าผู้ใช้ล็อกอินหรือไม่
// แก้ไข: ใช้ตัวแปร $base_url ใน header() ให้สอดคล้องกับไฟล์อื่น
if (!isset($_SESSION['user_id'])) {
    // 💡 การใช้ $base_url เพื่อความยืดหยุ่นในการ Redirect
    header("Location: " . (isset($base_url) ? $base_url : '/') . "views/login.php?error=กรุณาเข้าสู่ระบบก่อนเสนอวัสดุ");
    exit();
}

// ดึงข้อมูลผู้ใช้จาก Session มาใช้เป็นค่าเริ่มต้นในฟอร์ม
$logged_in_user_id = $_SESSION['user_id'];
$default_username = $_SESSION['username'] ?? '';
$default_email = $_SESSION['email'] ?? '';

$message = '';
$error = '';

// 2. ตรวจสอบการส่งฟอร์ม POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_material'])) {

    // ดึงข้อมูล: ใช้ชื่อตัวแปร $name และ $image_filename ตามชื่อคอลัมน์เดิมใน DB
    $name = trim($_POST['submitter_name'] ?? '');
    $material_type = trim($_POST['material_type'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image_filename = null; // ใช้ชื่อคอลัมน์เดิมใน DB

    // ตรวจสอบข้อมูลเบื้องต้น
    if (empty($name) || empty($material_type) || empty($quantity) || empty($contact_email) || empty($description)) {
        $error = "กรุณากรอกข้อมูลให้ครบทุกช่องที่มีเครื่องหมาย *";
    }

    // 3. การจัดการไฟล์อัปโหลด
    if (empty($error) && isset($_FILES['material_image']) && $_FILES['material_image']['error'] == 0) {

        $target_dir = "../assets/material_uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_ext = pathinfo($_FILES["material_image"]["name"], PATHINFO_EXTENSION);
        $image_filename = uniqid('material_', true) . "." . $file_ext; // ใช้ชื่อคอลัมน์เดิมใน DB
        $target_file = $target_dir . $image_filename;
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array(strtolower($file_ext), $allowed_types)) {
            $error = "⚠️ อนุญาตให้อัปโหลดเฉพาะไฟล์ JPG, JPEG, PNG, GIF เท่านั้น";
            $image_filename = null;
        } elseif ($_FILES["material_image"]["size"] > 2000000) {
            $error = "⚠️ ขนาดไฟล์ใหญ่เกิน 2MB";
            $image_filename = null;
        }

        if (empty($error) && !move_uploaded_file($_FILES["material_image"]["tmp_name"], $target_file)) {
            $error = "เกิดข้อผิดพลาดในการอัปโหลดไฟล์รูปภาพ";
            $image_filename = null;
        }
    }

    // 4. บันทึกข้อมูลลงฐานข้อมูลด้วย Prepared Statement
    if (empty($error)) {
        // ใช้ชื่อคอลัมน์เดิมในฐานข้อมูล (name และ image_filename)
        // เพื่อความสมบูรณ์ของระบบ (ถึงแม้จะไม่มีในฟอร์ม) ควรเพิ่ม user_id, status, submission_date (ถ้ามีใน DB)
        // **สมมติว่ามีการเพิ่ม `user_id` และให้ DB จัดการ `status` ('Pending') และ `submission_date` (CURRENT_TIMESTAMP)
        // หากไม่มีคอลัมน์ user_id, status, submission_date ให้ใช้ SQL ด้านล่างนี้:
        
        $sql = "INSERT INTO material_submissions 
                (name, material_type, quantity, contact_email, description, image_filename)
                VALUES (?, ?, ?, ?, ?, ?)";

        if ($stmt = $conn->prepare($sql)) {
            // ผูกค่าพารามิเตอร์: s=string
            $stmt->bind_param(
                "ssssss",
                $name, // ชื่อผู้เสนอ
                $material_type,
                $quantity,
                $contact_email,
                $description,
                $image_filename
            );

            if ($stmt->execute()) {
                // เปลี่ยน $message เป็น Session เพื่อให้แสดงผลได้เมื่อ Redirect (ถ้าต้องการ) แต่สำหรับหน้านี้ใช้ตัวแปรเดิม
                $message = "<div class='alert alert-success'>✅ ข้อมูลวัสดุถูกเสนอเรียบร้อยแล้ว! Maker/Admin จะติดต่อกลับไปเร็วที่สุด</div>";
                
                // 💡 เคลียร์ POST data เพื่อป้องกันการส่งซ้ำและเคลียร์ฟอร์ม
                $_POST = array(); 
            } else {
                $error = "Error: การบันทึกข้อมูลล้มเหลว: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Error: การเตรียมคำสั่ง SQL ล้มเหลว: " . $conn->error;
        }
    }
}
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-lg mt-5 border-success">
                <div class="card-header bg-success text-white text-center">
                    <h3 class="mb-0"><i class="bi bi-box-seam-fill"></i> เสนอวัสดุเหลือใช้เพื่อ Upcycle</h3>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= strip_tags($message) ?> 
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                             ⚠️ เกิดข้อผิดพลาด: <?= $error ?>
                             <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <p class="text-muted mb-4">กรุณากรอกรายละเอียดวัสดุที่ท่านต้องการเสนอ เพื่อให้ Maker
                        นำไปสร้างสรรค์ผลงาน</p>

                    <form action="" method="POST" enctype="multipart/form-data">

                        <div class="mb-3">
                            <label for="submitter_name" class="form-label">ชื่อผู้เสนอ (สำหรับติดต่อ) *</label>
                            <input type="text" class="form-control" id="submitter_name" name="submitter_name" required
                                value="<?= htmlspecialchars($_POST['submitter_name'] ?? ($message ? '' : $default_username)) ?>">
                        </div>

                        <div class="mb-3">
                            <label for="material_type" class="form-label">ชนิดวัสดุ * (เช่น ผ้ายีนส์, ยางรถยนต์,
                                ขวดพลาสติก)</label>
                            <input type="text" class="form-control" id="material_type" name="material_type" required
                                value="<?= htmlspecialchars($_POST['material_type'] ?? ($message ? '' : '')) ?>">
                        </div>

                        <div class="mb-3">
                            <label for="quantity" class="form-label">ปริมาณ/ขนาด โดยประมาณ *</label>
                            <input type="text" class="form-control" id="quantity" name="quantity" required
                                placeholder="เช่น 10 กิโลกรัม, ผ้า 5 เมตร, 20 ขวด"
                                value="<?= htmlspecialchars($_POST['quantity'] ?? ($message ? '' : '')) ?>">
                        </div>

                        <div class="mb-3">
                            <label for="contact_email" class="form-label">อีเมลติดต่อกลับ *</label>
                            <input type="email" class="form-control" id="contact_email" name="contact_email" required
                                value="<?= htmlspecialchars($_POST['contact_email'] ?? ($message ? '' : $default_email)) ?>">
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">รายละเอียดเพิ่มเติมเกี่ยวกับวัสดุ *</label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                required><?= htmlspecialchars($_POST['description'] ?? ($message ? '' : '')) ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="material_image" class="form-label">รูปภาพวัสดุ</label>
                            <input class="form-control" type="file" id="material_image" name="material_image"
                                accept="image/*">
                            <div class="form-text">ขนาดไฟล์ไม่เกิน 2MB (ถ้าไม่ใส่จะใช้ภาพว่าง)</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="submit_material"
                                class="btn btn-success btn-lg">ส่งข้อเสนอวัสดุ</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
if (isset($conn)) {
    $conn->close();
}
include '../includes/footer.php';
?>