<?php
// ไฟล์: views/maker_dashboard.php

// 🚨 1. รวมไฟล์กำหนดบทบาท (Roles)
include '../../config/roles.php';

// รวม Header และเริ่มต้น Session
include '../../includes/header.php';

// รวมไฟล์เชื่อมต่อฐานข้อมูล
include '../../config/db_connect.php';

// 2. ตรวจสอบสิทธิ์การเข้าถึง (Role-based Access Control)
// ตรวจสอบว่า Login อยู่หรือไม่ และมี Role เป็น Maker (ROLE_MAKER = 2)
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != ROLE_MAKER) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (Maker Required).";
    header('Location: ' . $base_url . 'index.php');
    exit();
}

$maker_id = $_SESSION['user_id'];
// ไม่จำเป็นต้องประกาศ $success_message และ $error_message ซ้ำ เพราะอยู่ใน header.php แล้ว
?>

<main> 
<div class="container my-5"> 
    <h1 class="mb-4 text-info">🎨 จัดการสินค้า Upcycled ของฉัน</h1>
    <p class="text-muted">คุณสามารถเพิ่ม แก้ไข หรือลบรายการสินค้า Upcycled และ DIY Kit ที่สร้างจากวัสดุเหลือใช้</p>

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
                $sql = "SELECT product_id, name, price, status, material_used, description, product_image FROM products WHERE user_id = ?";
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
                                <button class="btn btn-sm btn-warning me-2 edit-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editProductModal"
                                        data-product-id="<?= $product['product_id'] ?>">แก้ไข</button>
                                
                                <a href="../../controllers/ProductController.php?action=delete&id=<?= $product['product_id'] ?>" 
                                    class="btn btn-sm btn-danger" 
                                    onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบสินค้า: <?= htmlspecialchars($product['name']) ?>?');">ลบ</a>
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
                        
                        <input type="hidden" name="is_upcycled" value="1"> 
                        <input type="hidden" name="stock_quantity" value="1"> 
                        <input type="hidden" name="carbon_footprint" value="0">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-success">บันทึกสินค้า</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="editProductModalLabel">แก้ไขสินค้า Upcycled</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editProductForm" action="../../controllers/ProductController.php?action=update" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        
                        <input type="hidden" name="product_id" id="edit_product_id">

                        <div class="mb-3">
                            <label for="edit_product_name" class="form-label">ชื่อสินค้า</label>
                            <input type="text" class="form-control" id="edit_product_name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_price" class="form-label">ราคา (฿)</label>
                            <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_material_used" class="form-label">วัสดุหลักที่ใช้ Upcycle</label>
                            <input type="text" class="form-control" id="edit_material_used" name="material_used" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_description" class="form-label">รายละเอียดสินค้า</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_product_image" class="form-label">เปลี่ยนรูปภาพสินค้า (เลือกใหม่)</label>
                            <input type="file" class="form-control" id="edit_product_image" name="product_image">
                            <small class="text-muted mt-1">หากไม่เลือกรูปภาพใหม่ จะใช้รูปเดิม</small>
                        </div>

                        <div class="mb-3">
                            <label for="edit_status" class="form-label">สถานะ</label>
                            <select class="form-select" id="edit_status" name="status">
                                <option value="Active">พร้อมขาย</option>
                                <option value="Draft">ฉบับร่าง</option>
                                <option value="Sold Out">ขายหมดแล้ว</option>
                            </select>
                        </div>
                        
                        <input type="hidden" name="is_upcycled" id="edit_is_upcycled" value="1">
                        <input type="hidden" name="stock_quantity" id="edit_stock_quantity" value="1">

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-warning">บันทึกการแก้ไข</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div> 
</main>


<script>
$(document).ready(function() {
    // 1. ดักจับการคลิกปุ่ม "แก้ไข"
    $('.edit-btn').on('click', function() {
        var productId = $(this).data('product-id');
        
        // 2. ใช้ AJAX เพื่อดึงข้อมูลสินค้าจาก Controller (action=fetch)
        $.ajax({
            url: '../../controllers/ProductController.php?action=fetch&id=' + productId, 
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.product) {
                    var product = response.product;
                    
                    // 3. เติมข้อมูลลงใน Modal แก้ไข
                    $('#edit_product_id').val(product.product_id);
                    $('#edit_product_name').val(product.name);
                    $('#edit_price').val(product.price);
                    $('#edit_material_used').val(product.material_used);
                    $('#edit_description').val(product.description);
                    $('#edit_status').val(product.status); 

                    // 4. เปิด Modal
                    var editModal = new bootstrap.Modal(document.getElementById('editProductModal'));
                    editModal.show();
                } else {
                    alert('ไม่พบข้อมูลสินค้า: ' + (response.message || 'เกิดข้อผิดพลาดไม่ทราบสาเหตุ'));
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: ", status, error);
                alert('เกิดข้อผิดพลาดในการดึงข้อมูลสินค้า กรุณาลองใหม่');
            }
        });
    });
});
</script>


<?php
// 4. ปิดการเชื่อมต่อฐานข้อมูล
if (isset($conn)) {
    $conn->close();
}
// 5. รวม Footer (ซึ่งมี Bootstrap JS และปิดแท็ก </body>/</html>)
include '../../includes/footer.php';
?>