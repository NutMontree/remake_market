<?php
// ไฟล์: actions/upload_product.php
// ... (include db_connect.php และ session_start() แล้ว)

// ตรวจสอบว่ามีไฟล์รูปภาพถูกอัปโหลดมาหรือไม่
if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {

    $file_tmp_path = $_FILES['product_image']['tmp_name'];
    $file_name = $_FILES['product_image']['name'];
    $file_size = $_FILES['product_image']['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // 1. สร้างชื่อไฟล์ที่ไม่ซ้ำกัน
    $new_file_name = uniqid() . '.' . $file_ext;

    // 2. กำหนดโฟลเดอร์ปลายทาง
    $upload_dir = '../assets/images/products/';
    $dest_path = $upload_dir . $new_file_name;

    // 3. ย้ายไฟล์ไปยังโฟลเดอร์ปลายทาง
    if (move_uploaded_file($file_tmp_path, $dest_path)) {

        // 4. บันทึกชื่อไฟล์ลงในฐานข้อมูล
        $product_name = $_POST['name'];
        // ... ข้อมูลสินค้าอื่นๆ

        // **นี่คือส่วนสำคัญในการบันทึกชื่อไฟล์**
        $image_db_path = $conn->real_escape_string($new_file_name);

        $sql = "INSERT INTO products (name, product_image, user_id) 
                VALUES ('$product_name', '$image_db_path', '{$_SESSION['user_id']}')";

        if ($conn->query($sql)) {
            $_SESSION['success'] = "เพิ่มสินค้าและรูปภาพสำเร็จ";
        } else {
            $_SESSION['error'] = "บันทึกข้อมูลสินค้าล้มเหลว: " . $conn->error;
        }

    } else {
        $_SESSION['error'] = "อัปโหลดไฟล์ล้มเหลว";
    }

} else {
    // กรณีไม่มีการอัปโหลดไฟล์ หรือมีข้อผิดพลาด
    // ... ดำเนินการบันทึกข้อมูลโดยไม่มีรูปภาพ หรือแสดงข้อผิดพลาด
}

// header("Location: ...")
// exit;
?>