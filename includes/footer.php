<?php
// ไฟล์: includes/footer.php
// Description: ปิดโครงสร้าง HTML, รวม JavaScript Libraries และแสดงส่วนท้าย (Footer)
?>

</main> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base_url ?>assets/js/script.js"></script>

<footer class="bg-light text-center text-lg-start mt-5 py-3 border-top">
    <div class="container">
        <div class="row">
            <div class="col-md-6 text-md-start">
                <p class="mb-0 text-muted">© <?= date("Y") ?> Remake Market: Green Digital Project</p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-0 text-muted">สนับสนุนโดย: XAMPP, Bootstrap V5, PHP Libraries</p>
            </div>
        </div>
    </div>
</footer>
</body>
</html>