<?php
$pageTitle = 'Patient Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_role('patient');

$userId = current_user()['id'];
$counts = $pdo->prepare(
    "SELECT
        SUM(status IN ('pending','approved')) AS upcoming,
        SUM(status = 'completed') AS completed,
        SUM(status = 'cancelled') AS cancelled
     FROM appointments WHERE patient_id = ?"
);
$counts->execute([$userId]);
$stats = $counts->fetch();
$appointments = $pdo->prepare(
    "SELECT a.*, u.name AS doctor_name, d.specialization
     FROM appointments a
     JOIN doctors doc ON doc.user_id = a.doctor_id
     JOIN users u ON u.id = doc.user_id
     JOIN doctors d ON d.user_id = a.doctor_id
     WHERE a.patient_id = ? AND a.status IN ('pending','approved')
     ORDER BY a.appointment_date, a.appointment_time LIMIT 5"
);
$appointments->execute([$userId]);
$upcoming = $appointments->fetchAll();
?>
<section class="dashboard-section py-5"><div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div><h1 class="fw-bold mb-1">Patient dashboard</h1><p class="text-secondary mb-0">Welcome, <?= e(current_user()['name']) ?></p></div>
        <a class="btn btn-primary" href="<?= e(url('patient/book-appointment.php')) ?>"><i class="bi bi-plus-circle me-2"></i>Book appointment</a>
    </div>
    <div class="row g-4 mb-5">
        <div class="col-md-4"><div class="stat-card"><span>Upcoming</span><strong><?= (int) ($stats['upcoming'] ?? 0) ?></strong></div></div>
        <div class="col-md-4"><div class="stat-card success"><span>Completed</span><strong><?= (int) ($stats['completed'] ?? 0) ?></strong></div></div>
        <div class="col-md-4"><div class="stat-card danger"><span>Cancelled</span><strong><?= (int) ($stats['cancelled'] ?? 0) ?></strong></div></div>
    </div>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card"><div class="card-body p-4">
                <h4 class="mb-4">Upcoming appointments</h4>
                <?php if (!$upcoming): ?><div class="alert alert-info">You have no upcoming appointments.</div><?php endif; ?>
                <?php foreach ($upcoming as $appointment): ?>
                    <div class="appointment-row">
                        <div><strong><?= e($appointment['doctor_name']) ?></strong><div class="text-secondary small"><?= e($appointment['specialization']) ?></div></div>
                        <div><span class="d-block"><?= format_date($appointment['appointment_date']) ?></span><span class="small text-secondary"><?= format_time($appointment['appointment_time']) ?></span></div>
                        <?= status_badge($appointment['status']) ?>
                    </div>
                <?php endforeach; ?>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-body p-4">
                <h5>Quick links</h5>
                <a class="dashboard-link" href="<?= e(url('patient/my-appointments.php')) ?>"><i class="bi bi-calendar-check"></i>My appointments</a>
                <a class="dashboard-link" href="<?= e(url('patient/appointment-history.php')) ?>"><i class="bi bi-clock-history"></i>Appointment history</a>
                <a class="dashboard-link" href="<?= e(url('patient/profile.php')) ?>"><i class="bi bi-person"></i>My profile</a>
            </div></div>
        </div>
    </div>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
