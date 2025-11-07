/*
 * File: script.js
 * Project: Remake Market - Green Digital Project
 * Description: Main JavaScript/jQuery file for dynamic interactions and client-side validation.
 */

// ใช้ jQuery ready function เพื่อให้แน่ใจว่า DOM โหลดเสร็จก่อนรันโค้ด
$(document).ready(function () {
    console.log("Remake Market: Script loaded successfully.");

    // =============================================================
    // 1. Client-side Validation (ตัวอย่างจาก views/register.php)
    //    เพื่อให้แน่ใจว่าโค้ด Validation ทำงานได้แม้จะเข้าถึงหน้าอื่น
    //    โค้ดนี้ควรอยู่ใน views/register.php แต่มีไว้ที่นี่เพื่อความสมบูรณ์
    // =============================================================

    $("#registrationForm").submit(function (event) {
        let isValid = true;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        // ฟังก์ชันช่วยในการจัดการสถานะ invalid
        function validateInput(inputElement, condition) {
            if (condition) {
                inputElement.addClass("is-invalid");
                isValid = false;
            } else {
                inputElement.removeClass("is-invalid");
            }
        }

        // ตรวจสอบ Username
        const usernameInput = $("#username");
        validateInput(usernameInput, usernameInput.val().trim() === "");

        // ตรวจสอบ Email format
        const emailInput = $("#email");
        validateInput(emailInput, !emailRegex.test(emailInput.val()));

        // ตรวจสอบ Password Length (ขั้นต่ำ 6 ตัวอักษร)
        const passwordInput = $("#password");
        validateInput(passwordInput, passwordInput.val().length < 6);

        // ตรวจสอบ Password Match
        const confirmPasswordInput = $("#confirm_password");
        validateInput(confirmPasswordInput, passwordInput.val() !== confirmPasswordInput.val());

        if (!isValid) {
            event.preventDefault(); // หยุดการส่งฟอร์มถ้า Validation ไม่ผ่าน
        }
    });

    // =============================================================
    // 2. Interactive Elements (เช่น การจัดการ Navbar)
    // =============================================================

    // ตัวอย่าง: เพิ่ม class 'scrolled' ให้ navbar เมื่อเลื่อนหน้าจอ
    $(window).scroll(function () {
        if ($(this).scrollTop() > 50) {
            $('.navbar').addClass('shadow-sm');
        } else {
            $('.navbar').removeClass('shadow-sm');
        }
    });

    // =============================================================
    // 3. Data Visualization (พื้นที่สำหรับ Chart.js, CanvasJS)
    // =============================================================

    /*
    // ตัวอย่างโค้ด Chart.js ที่จะใช้ใน views/admin/dashboard.php
    if ($('#greenDigitalChart').length) {
        // ดึงข้อมูลผ่าน AJAX หรือใช้ข้อมูล PHP ที่ฝังไว้
        var ctx = document.getElementById('greenDigitalChart').getContext('2d');
        var myChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['กระดาษ', 'พลาสติก', 'โลหะ'],
                datasets: [{
                    label: 'ปริมาณขยะ Upcycle (kg)',
                    data: [120, 190, 30], // สมมติข้อมูล
                    backgroundColor: ['#198754', '#ffc107', '#0dcaf0'],
                }]
            },
            options: {
                responsive: true
            }
        });
    }
    */

    // =============================================================
    // 4. DataTables Initialization (สำหรับหน้าจัดการ Admin/Maker)
    // =============================================================

    /*
    // ตัวอย่างโค้ด DataTables ที่จะใช้ในหน้าจัดการสินค้า (Maker) หรือตารางสมาชิก (Admin)
    if ($('#dataTableProducts').length) {
        $('#dataTableProducts').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.25/i18n/Thai.json" 
            }
        });
    }
    */

});