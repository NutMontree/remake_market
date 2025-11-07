<?php
// รวม Header และเริ่มต้น Session
include '../../includes/header.php';

// รวมไฟล์เชื่อมต่อฐานข้อมูล
include '../../config/db_connect.php';

// 1. ตรวจสอบสิทธิ์การเข้าถึง (Role-based Access Control)
// ตรวจสอบว่า Login อยู่หรือไม่ และมี Role เป็น Maker (ROLE_MAKER = 2)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != ROLE_MAKER) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (Maker Required).";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

$maker_id = $_SESSION['user_id'];
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<h1 class="mb-4 text-info">🎨 จัดการสินค้า Upcycled ของฉัน</h1>
<p class="text-muted">คุณสามารถเพิ่ม แก้ไข หรือลบรายการสินค้า Upcycled และ DIY Kit ที่สร้างจากวัสดุเหลือใช้</p>

<?php if ($success_message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
<?php endif; ?>
<?php if ($error_message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>

<button type="button" class="btn btn-success mb-4" data-bs-toggle="modal" data-bs-target="#addProductModal">
  + เพิ่มสินค้าใหม่
</button>

<hr>

<h2 class="mb-3">รายการสินค้าทั้งหมด</h2>
<div class="table-responsive">
    <table id="productTable" class="table table-striped table-bordered">
        <thead class="bg-light">
            <tr>
                <th>รหัส</th>
                <th>ชื่อสินค้า</th>
                <th>ราคา</th>
                <th>สถานะ</th>
                <th>วัสดุหลัก</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // ดึงข้อมูลสินค้าเฉพาะ Maker คนปัจจุบัน
            $sql = "SELECT product_id, name, price, status, material_used FROM Product WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $maker_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0):
                while ($product = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($product['product_id']) ?></td>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td>฿<?= number_format($product['price'], 2) ?></td>
                        <td>
                            <span class="badge bg-<?= ($product['status'] == 'Active') ? 'success' : 'secondary'; ?>">
                                <?= htmlspecialchars($product['status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($product['material_used']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning me-2">แก้ไข</button>
                            <button class="btn btn-sm btn-danger">ลบ</button>
                        </td>
                    </tr>
                    <?php
                endwhile;
            else:
                ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">คุณยังไม่ได้เพิ่มสินค้า Upcycled ใดๆ</td>
                </tr>
                <?php
            endif;
            $stmt->close();
            ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="addProductModalLabel">เพิ่มสินค้า Upcycled ใหม่</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="../../controllers/ProductController.php?action=create" method="POST" enctype="multipart/form-data">
        <div class="modal-body">
            
            <input type="hidden" name="user_id" value="<?= $maker_id ?>">

            <div class="mb-3">
                <label for="product_name" class="form-label">ชื่อสินค้า</label>
                <input type="text" class="form-control" id="product_name" name="name" required>
            </div>
            
            <div class="mb-3">
                <label for="price" class="form-label">ราคา (฿)</label>
                <input type="number" step="0.01" class="form-control" id="price" name="price" required>
            </div>

            <div class="mb-3">
                <label for="material_used" class="form-label">วัสดุหลักที่ใช้ Upcycle</label>
                <input type="text" class="form-control" id="material_used" name="material_used" placeholder="เช่น เศษไม้, ขวดพลาสติก" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">รายละเอียดสินค้า</label>
                <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
            </div>
            
            <div class="mb-3">
                <label for="product_image" class="form-label">รูปภาพสินค้า</label>
                <input type="file" class="form-control" id="product_image" name="product_image">
            </div>

            <div class="mb-3">
                <label for="status" class="form-label">สถานะ</label>
                <select class="form-select" id="status" name="status">
                    <option value="Active">พร้อมขาย</option>
                    <option value="Draft">ฉบับร่าง</option>
                </select>
            </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
          <button type="submit" class="btn btn-success">บันทึกสินค้า</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
// ปิดการเชื่อมต่อฐานข้อมูล
if (isset($conn)) {
    $conn->close();
}
// รวม Footer (ต้องมี jQuery และ Bootstrap JS ที่นี่)
include '../../includes/footer.php';
?>