<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';

$departments = $pdo->query("SELECT * FROM departments WHERE status = 'active' ORDER BY name LIMIT 8")->fetchAll();
$doctors = $pdo->query(
    "SELECT u.name, d.specialization, d.qualification, d.consultation_fee, dep.name AS department_name
     FROM doctors d
     JOIN users u ON u.id = d.user_id
     JOIN departments dep ON dep.id = d.department_id
     WHERE d.status = 'active' AND u.status = 'active'
     ORDER BY d.experience_years DESC LIMIT 6"
)->fetchAll();
?>
<section class="hero-section py-5">
    <div class="container py-lg-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge bg-primary-subtle text-primary px-3 py-2 mb-3">Trusted medical care</span>
                <h1 class="display-4 fw-bold mb-3">Your Health, <span class="text-primary">Your Time</span>, Your Appointment.</h1>
                <p class="lead text-secondary mb-4">Find the right doctor, check availability and book your appointment in just a few clicks.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(url('patient/book-appointment.php')) ?>" class="btn btn-primary btn-lg px-4">Book appointment</a>
                    <a href="<?= e(url('doctors.php')) ?>" class="btn btn-outline-primary btn-lg px-4">Find a doctor</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="glass-card p-4 p-lg-5">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="icon-box"><i class="bi bi-calendar-check"></i></div>
                        <div><h5 class="mb-1">Easy appointment booking</h5><p class="text-secondary mb-0">Choose a department, doctor and available slot.</p></div>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="icon-box teal"><i class="bi bi-shield-check"></i></div>
                        <div><h5 class="mb-1">Secure patient account</h5><p class="text-secondary mb-0">Your account and appointments stay protected.</p></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-box purple"><i class="bi bi-clock-history"></i></div>
                        <div><h5 class="mb-1">Manage appointments</h5><p class="text-secondary mb-0">Reschedule or cancel from your dashboard.</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div><span class="text-primary fw-semibold">Our specialties</span><h2 class="fw-bold">Hospital departments</h2></div>
            <a href="<?= e(url('departments.php')) ?>" class="btn btn-link">View all</a>
        </div>
        <div class="row g-4">
            <?php foreach ($departments as $department): ?>
                <div class="col-sm-6 col-lg-3">
                    <a class="card h-100 text-decoration-none department-card" href="<?= e(url('doctors.php?department=' . $department['id'])) ?>">
                        <div class="card-body p-4">
                            <div class="icon-box mb-3"><i class="bi bi-hospital"></i></div>
                            <h5 class="text-dark"><?= e($department['name']) ?></h5>
                            <p class="text-secondary small mb-0"><?= e($department['specialization']) ?></p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5"><span class="text-primary fw-semibold">Medical experts</span><h2 class="fw-bold">Featured doctors</h2></div>
        <div class="row g-4">
            <?php foreach ($doctors as $doctor): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body p-4">
                            <div class="doctor-avatar mb-3"><i class="bi bi-person-fill"></i></div>
                            <h5><?= e($doctor['name']) ?></h5>
                            <p class="text-primary mb-1"><?= e($doctor['specialization']) ?></p>
                            <p class="text-secondary small"><?= e($doctor['department_name']) ?> · <?= e($doctor['qualification']) ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>₹<?= e(number_format((float) $doctor['consultation_fee'], 2)) ?></strong>
                                <a href="<?= e(url('patient/book-appointment.php')) ?>" class="btn btn-sm btn-outline-primary">Book now</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
