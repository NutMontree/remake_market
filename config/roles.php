<?php
/**
 * File: roles.php
 * Description: กำหนดค่าคงที่สำหรับบทบาท (Roles) ในระบบ
 */

// 1 = Admin (ผู้ดูแลระบบ)
if (!defined('ROLE_ADMIN')) {
    define('ROLE_ADMIN', 1);
}

// 2 = Maker (ผู้ผลิตสินค้า Upcycled)
if (!defined('ROLE_MAKER')) {
    define('ROLE_MAKER', 2);
}

// 3 = Customer (ลูกค้าทั่วไป)
if (!defined('ROLE_CUSTOMER')) {
    define('ROLE_CUSTOMER', 3);
}

