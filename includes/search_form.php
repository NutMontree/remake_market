<?php
// ไฟล์: includes/search_form.php
// Component สำหรับแสดงฟอร์มค้นหา

// ตรวจสอบตัวแปร $search_query 
$search_query = $search_query ?? '';
?>

<form class="d-flex" action="" method="GET">
    <input 
        class="form-control me-2" 
        type="search" 
        placeholder="ค้นหาสินค้า Upcycled เช่น กระเป๋า, ยีนส์" 
        aria-label="Search" 
        name="search" 
        value="<?php echo htmlspecialchars($search_query); ?>"
    >
    <button class="btn btn-outline-success" type="submit">ค้นหา</button>
</form>