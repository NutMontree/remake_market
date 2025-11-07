<?php
$base_url = 'http://localhost/remake_market/';
/**
 * File: db_connect.php
 * Description: ตั้งค่าและสร้างการเชื่อมต่อฐานข้อมูล MySQL (mysqli)
 */

// 1. กำหนดค่าการเชื่อมต่อฐานข้อมูล
if (!defined('DB_SERVER')) {
    define('DB_SERVER', 'localhost');
    define('DB_USERNAME', 'root'); 	// ชื่อผู้ใช้เริ่มต้นของ XAMPP
    define('DB_PASSWORD', ''); 	 	// รหัสผ่านเริ่มต้นของ XAMPP (มักจะเป็นค่าว่าง)
    define('DB_NAME', 'remake_market_db'); // ชื่อฐานข้อมูลโปรเจกต์ของคุณ
}

// 2. สร้างการเชื่อมต่อฐานข้อมูล
if (!isset($conn)) {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

    // 3. ตรวจสอบการเชื่อมต่อ
    if ($conn->connect_error) {
        // หากต้องการดีบักเพิ่มเติม ให้เปิดบรรทัดล่างนี้ (ในไฟล์จริงควรจัดการ error ให้สวยงามกว่านี้)
        // die("Connection failed: " . $conn->connect_error); 
    } else {
        // 4. ตั้งค่าภาษา (CharSet)
        $conn->set_charset("utf8mb4");
    }
}
?>