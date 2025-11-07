<?php
// ไฟล์: views/admin/material_submissions.php
// หน้าสำหรับ Admin ในการดูและจัดการรายการข้อเสนอวัสดุเหลือใช้

// 🚨 1. รวมไฟล์กำหนดบทบาท (Roles)
include '../../config/roles.php';

// กำหนดเส้นทาง
include '../../includes/header.php';
include '../../config/db_connect.php';

// 2. การตรวจสอบสิทธิ์ (Authorization Check)
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != ROLE_ADMIN) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    // 💡 การใช้ $base_url ที่อาจไม่ได้ถูก include จากที่อื่น ต้องตรวจสอบการมีอยู่
    header("Location: " . (isset($base_url) ? $base_url : '/') . "views/login.php");
    exit();
}

// ----------------------------------------------------
// 🔑 PHP Logic: ดึงข้อมูลข้อเสนอวัสดุ (เพิ่มคอลัมน์ status และจัดการ submission_date)
// ----------------------------------------------------
$submissions = [];
$error_message = '';

// 💡 กำหนด Default $base_url หากไม่มีการกำหนดจาก header.php หรือ config
if (!isset($base_url)) {
    // ใช้ค่าเดียวกับที่คุณกำหนดใน Controller
    $base_url = 'http://localhost/remake_market/';
}


if ($conn) {
    try {
        // แก้ไข: ลบคอมเมนต์ที่ทำให้เกิด syntax error และจัดรูปแบบ SQL ให้ชัดเจน
        $sql_submissions = "SELECT 
                                ms.submission_id,
                                ms.name, 
                                ms.material_type,
                                ms.quantity,
                                ms.contact_email,
                                ms.description,
                                ms.image_filename,
                                ms.status,       
                                ms.submission_date 
                            FROM 
                                material_submissions ms
                            ORDER BY ms.submission_id DESC"; // จัดเรียงตาม ID ล่าสุด

        $result = $conn->query($sql_submissions);

        if ($result) {
            $submissions = $result->fetch_all(MYSQLI_ASSOC);
        } else {
            // แสดงข้อความ Error หาก SQL ผิดพลาด เช่น ลืมเพิ่มคอลัมน์ submission_date 
            $error_message = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $conn->error . " (💡 ตรวจสอบคอลัมน์ status และ submission_date)";
        }

    } catch (Exception $e) {
        error_log("Material Submissions Error: " . $e->getMessage());
        $error_message = "⚠️ ไม่สามารถดึงข้อมูลข้อเสนอวัสดุได้ กรุณาตรวจสอบฐานข้อมูล";
    }
} else {
    $error_message = "ไม่สามารถเชื่อมต่อฐานข้อมูลได้";
}
// ----------------------------------------------------
?>

<div class="container my-5">
    <h1 class="mb-4 text-warning"><i class="bi bi-recycle"></i> รายการข้อเสนอวัสดุเหลือใช้</h1>
    <p class="text-muted">หน้าสำหรับผู้ดูแลระบบในการตรวจสอบ อนุมัติ หรือปฏิเสธ ข้อเสนอวัสดุเหลือใช้จากผู้ใช้งาน</p>

    <hr class="my-4">

    <?php
    // แสดงข้อความแจ้งเตือน (Success/Error)
    if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success'];
            unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif;

    if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $_SESSION['error'];
            unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif;

    if ($error_message): ?>
        <div class="alert alert-danger" role="alert"><?= $error_message ?></div>
    <?php endif; ?>

    <?php if (empty($submissions)): ?>
        <div class="alert alert-info text-center py-5" role="alert">
            <h4 class="alert-heading">🚧 ไม่มีข้อเสนอวัสดุใหม่ในระบบ ณ ขณะนี้</h4>
            <p>ผู้ใช้งานสามารถส่งข้อเสนอวัสดุเหลือใช้ผ่านหน้า <a href="<?= $base_url ?>views/submit_material.php"
                    class="alert-link">ส่งข้อเสนอวัสดุ</a></p>
        </div>
    <?php else: ?>
        <div class="table-responsive bg-white p-3 rounded shadow-sm">
            <table class="table table-hover table-striped">
                <thead class="table-warning">
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">ชนิดวัสดุ</th>
                        <th scope="col">ผู้เสนอ</th>
                        <th scope="col">จำนวน</th>
                        <th scope="col">วันที่เสนอ</th>
                        <th scope="col">สถานะ</th>
                        <th scope="col">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $counter = 1;
                    foreach ($submissions as $sub):
                        // ใช้ค่าจริงจาก DB
                        $status_text = $sub['status'] ?? 'Pending'; // 💡 กำหนดค่า default 'Pending'
                        $date_text = $sub['submission_date'] ? date('d/m/Y', strtotime($sub['submission_date'])) : 'ไม่ระบุ';

                        $status_class = match ($status_text) {
                            'Approved' => 'bg-success',
                            'Rejected' => 'bg-danger',
                            default => 'bg-warning text-dark', // สำหรับ 'Pending'
                        };

                        // 💡 แก้ไข: การสร้าง Path รูปภาพให้ถูกต้องใน data-image attribute
                        $image_path = $sub['image_filename']
                            ? $base_url . 'assets/material_uploads/' . $sub['image_filename']
                            : $base_url . 'assets/images/placeholder.jpg'; // สมมติว่ามี placeholder.jpg
                        ?>
                        <tr>
                            <th scope="row"><?= $counter++ ?></th>
                            <td><?= htmlspecialchars($sub['material_type'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($sub['name'] ?? 'ไม่ระบุ') ?></td>
                            <td><?= htmlspecialchars($sub['quantity'] ?? '0') ?></td>
                            <td><?= htmlspecialchars($date_text) ?></td>
                            <td><span class="badge <?= $status_class ?>"><?= htmlspecialchars($status_text) ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal"
                                    data-bs-target="#viewModal" data-id="<?= $sub['submission_id'] ?? '' ?>"
                                    data-name="<?= htmlspecialchars($sub['material_type'] ?? '') ?>"
                                    data-description="<?= htmlspecialchars($sub['description'] ?? '') ?>"
                                    data-email="<?= htmlspecialchars($sub['contact_email'] ?? '') ?>"
                                    data-submitter="<?= htmlspecialchars($sub['name'] ?? 'ไม่ระบุ') ?>"
                                    data-image="<?= htmlspecialchars($image_path) ?>">
                                    <i class="bi bi-eye"></i> ตรวจสอบ
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</div>

<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="viewModalLabel">รายละเอียดข้อเสนอ: <span id="modal-material-name"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p><strong>ชื่อผู้เสนอ:</strong> <span id="modal-submitter-name"></span></p>
                <p><strong>อีเมลติดต่อ:</strong> <span id="modal-contact-email"></span></p>
                <p><strong>รายละเอียด:</strong> <span id="modal-description"></span></p>
                <div class="mb-3">
                    <strong>รูปภาพวัสดุ:</strong>
                    <img id="modal-image" src="" class="img-fluid rounded mt-2 border" alt="รูปภาพวัสดุ">
                </div>
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-3">
                    <a id="btn-approve" href="#" class="btn btn-success"><i class="bi bi-check-circle"></i> อนุมัติ</a>
                    <a id="btn-reject" href="#" class="btn btn-danger"><i class="bi bi-x-circle"></i> ปฏิเสธ</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // JavaScript เพื่อส่งข้อมูลไปยัง Modal เมื่อคลิกปุ่มตรวจสอบ
    document.addEventListener('DOMContentLoaded', function () {
        const viewModal = document.getElementById('viewModal');
        viewModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');

            // ดึงข้อมูลจากปุ่ม
            const materialName = button.getAttribute('data-name');
            const description = button.getAttribute('data-description');
            const contactEmail = button.getAttribute('data-email');
            const submitterName = button.getAttribute('data-submitter');
            const imageURL = button.getAttribute('data-image'); // Path ถูกต้องแล้วจาก PHP

            // อัปเดต Modal content
            document.getElementById('modal-material-name').textContent = materialName;
            document.getElementById('modal-submitter-name').textContent = submitterName;
            document.getElementById('modal-contact-email').textContent = contactEmail;
            document.getElementById('modal-description').textContent = description;
            document.getElementById('modal-image').src = imageURL;
            document.getElementById('modal-image').alt = 'รูปภาพของ: ' + materialName;

            // 🌟🌟🌟 แก้ไข: ใช้ Base URL ที่ถูกต้องของ PHP 🌟🌟🌟
            // Path ที่สมบูรณ์แบบ: BASE_URL + Path ที่เหลือไปยัง Controller
            // ใช้ค่าจาก PHP $base_url เพื่อให้ถูกต้อง
            const fullPath = '<?= $base_url ?>controllers/Admin/material_submission_controller.php?action=';

            document.getElementById('btn-approve').href = fullPath + 'approve&id=' + id;
            document.getElementById('btn-reject').href = fullPath + 'reject&id=' + id;
        });
    });
</script>

<?php
// 3. ปิดการเชื่อมต่อฐานข้อมูลและรวม Footer
if (isset($conn)) {
    $conn->close();
}
include '../../includes/footer.php';
?>