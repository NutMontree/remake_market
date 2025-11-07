<?php
/**
 * File: views/admin/manage_users.php
 * Description: หน้าสำหรับ Admin จัดการผู้ใช้งานทั้งหมดในระบบ (ดู, แก้ไขบทบาท, ระงับ/เปิดใช้งานบัญชี)
 */

// 1. รวมไฟล์กำหนดบทบาท (Roles) และ Header
include '../../config/roles.php';
include '../../includes/header.php';
include '../../config/db_connect.php';

// 2. การตรวจสอบสิทธิ์ (Authorization Check)
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] ?? 0) != ROLE_ADMIN) {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    header("Location: " . $base_url . "views/login.php");
    exit();
}

$users = [];
$roles = [];
$error_message = '';

// 3. ดึงข้อมูลบทบาท (Roles) ทั้งหมด
if ($conn) {
    $sql_roles = "SELECT role_id, role_name FROM roles ORDER BY role_id ASC";
    $result_roles = $conn->query($sql_roles);
    if ($result_roles) {
        while ($row = $result_roles->fetch_assoc()) {
            $roles[$row['role_id']] = $row['role_name'];
        }
    }

    // 4. ดึงข้อมูลผู้ใช้ทั้งหมดพร้อมชื่อบทบาท
    // สมมติว่าตาราง users มีคอลัมน์ role_id และตาราง roles มี role_id, role_name
    $sql_users = "SELECT 
                    u.user_id, 
                    u.username, 
                    u.email, 
                    r.role_name,
                    u.role_id,
                    u.is_active,
                    u.created_at
                  FROM users u
                  JOIN roles r ON u.role_id = r.role_id
                  ORDER BY u.user_id DESC";
    
    $result_users = $conn->query($sql_users);

    if ($result_users) {
        while ($row = $result_users->fetch_assoc()) {
            $users[] = $row;
        }
    } else {
        $error_message = "ไม่สามารถดึงข้อมูลผู้ใช้งานจากฐานข้อมูลได้: " . $conn->error;
    }
}
?>

<div class="container my-5">
    <h1 class="mb-4 text-primary"><i class="bi bi-person-lines-fill me-2"></i> จัดการผู้ใช้งาน</h1>
    <p class="text-muted">รายการบัญชีผู้ใช้ทั้งหมดในระบบ พร้อมสิทธิ์ในการแก้ไขบทบาทและสถานะการใช้งาน</p>

    <a href="<?= $base_url ?>views/admin/dashboard.php" class="btn btn-outline-secondary mb-3">
        <i class="bi bi-arrow-left"></i> กลับไป Admin Dashboard
    </a>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($users)): ?>
        <div class="alert alert-info text-center">
            <i class="bi bi-info-circle"></i> ไม่พบผู้ใช้งานในระบบ
        </div>
    <?php else: ?>
        <div class="table-responsive bg-white shadow-sm rounded p-3">
            <table class="table table-hover table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>ชื่อผู้ใช้</th>
                        <th>อีเมล</th>
                        <th>บทบาท (Role)</th>
                        <th>สถานะ</th>
                        <th>วันที่สร้าง</th>
                        <th class="text-center">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['user_id']) ?></td>
                            <td>
                                <?= htmlspecialchars($user['username']) ?>
                                <?php if ($user['role_id'] == ROLE_ADMIN): ?>
                                    <span class="badge bg-danger ms-2">SUPER</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        if ($user['role_id'] == ROLE_ADMIN) echo 'bg-danger';
                                        else if ($user['role_id'] == ROLE_MAKER) echo 'bg-success';
                                        else echo 'bg-info';
                                    ?>">
                                    <?= htmlspecialchars($user['role_name']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['is_active'] == 1): ?>
                                    <span class="badge bg-success">ใช้งาน</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">ระงับ</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-primary" 
                                        data-bs-toggle="modal" data-bs-target="#editUserModal"
                                        data-user-id="<?= $user['user_id'] ?>"
                                        data-username="<?= htmlspecialchars($user['username']) ?>"
                                        data-current-role-id="<?= $user['role_id'] ?>"
                                        data-is-active="<?= $user['is_active'] ?>">
                                    <i class="bi bi-pencil"></i> จัดการ
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</div>

<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editUserModalLabel">
                    <i class="bi bi-gear-fill me-2"></i> จัดการผู้ใช้: <span id="modalUsername"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= $base_url ?>controllers/Admin/user_management_controller.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="modalUserId">

                    <div class="mb-3">
                        <label for="roleId" class="form-label fw-bold">เปลี่ยนบทบาท</label>
                        <select class="form-select" id="roleId" name="role_id" required>
                            <?php foreach ($roles as $id => $name): ?>
                                <option value="<?= $id ?>"><?= htmlspecialchars($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text text-danger">⚠️ การเปลี่ยนบทบาท Admin ควรทำด้วยความระมัดระวัง</div>
                    </div>

                    <div class="mb-3">
                        <label for="isActive" class="form-label fw-bold">สถานะบัญชี</label>
                        <select class="form-select" id="isActive" name="is_active" required>
                            <option value="1">ใช้งาน (Active)</option>
                            <option value="0">ระงับ (Suspended)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" name="action" value="update_user" class="btn btn-primary">
                        <i class="bi bi-save"></i> บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#editUserModal').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget); 
            var userId = button.data('user-id');
            var username = button.data('username');
            var currentRoleId = button.data('current-role-id');
            var isActive = button.data('is-active');

            var modal = $(this);
            modal.find('#modalUserId').val(userId);
            modal.find('#modalUsername').text(username);
            modal.find('#roleId').val(currentRoleId);
            modal.find('#isActive').val(isActive);
        });
    });
</script>

<?php
// 5. ปิดการเชื่อมต่อฐานข้อมูลและรวม Footer
if (isset($conn)) {
    $conn->close();
}
include '../../includes/footer.php';
?>