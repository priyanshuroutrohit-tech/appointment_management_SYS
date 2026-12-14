</main>
<footer class="footer bg-dark text-white py-5 mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <h4><i class="bi bi-heart-pulse-fill text-primary me-2"></i>MediBook</h4>
                <p class="text-white-50">Your Health, Your Time, Your Appointment.</p>
            </div>
            <div class="col-lg-3">
                <h6>Quick links</h6>
                <a class="d-block text-white-50 text-decoration-none" href="<?= e(url('doctors.php')) ?>">Find a doctor</a>
                <a class="d-block text-white-50 text-decoration-none" href="<?= e(url('departments.php')) ?>">Departments</a>
            </div>
            <div class="col-lg-4">
                <h6>Contact</h6>
                <p class="text-white-50 mb-1"><i class="bi bi-envelope me-2"></i>contact@medibook.local</p>
                <p class="text-white-50"><i class="bi bi-telephone me-2"></i>+91 98765 43210</p>
            </div>
        </div>
        <hr class="border-secondary">
        <p class="small text-white-50 mb-0">&copy; <?= date('Y') ?> MediBook. Academic demonstration system.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
