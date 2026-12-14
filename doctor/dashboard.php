<?php
$pageTitle = 'Doctor Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_role('doctor');
$doctorId = current_user()['id'];

$counts = $pdo->prepare(
    "SELECT
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'completed') AS completed
     FROM appointments WHERE doctor_id = ?"
);
$counts->execute([$doctorId]);
$stats = $counts->fetch();
$upcoming = $pdo->prepare(
    "SELECT a.*, u.name AS patient_name, u.phone
     FROM appointments a
     JOIN patients p ON p.user_id = a.patient_id
     JOIN users u ON u.id = p.user_id
     WHERE a.doctor_id = ? AND a.appointment_date >= CURDATE()
     AND a.status NOT IN ('cancelled','rejected')
     ORDER BY a.appointment_time"
);
$upcoming->execute([$doctorId]);
$appointments = $upcoming->fetchAll();
?>
<section class="dashboard-section py-5"><div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="fw-bold mb-1">Doctor dashboard</h1><p class="text-secondary mb-0">Welcome, <?= e(current_user()['name']) ?></p></div></div>
    <div class="row g-4 mb-5">
        <div class="col-md-4"><div class="stat-card"><span>Pending requests</span><strong><?= (int) ($stats['pending'] ?? 0) ?></strong></div></div>
        <div class="col-md-4"><div class="stat-card success"><span>Approved</span><strong><?= (int) ($stats['approved'] ?? 0) ?></strong></div></div>
        <div class="col-md-4"><div class="stat-card"><span>Completed</span><strong><?= (int) ($stats['completed'] ?? 0) ?></strong></div></div>
    </div>
    <div class="row g-4">
        <div class="col-lg-8"><div class="card"><div class="card-body p-4">
            <h4 class="mb-4">Today's & upcoming appointments</h4>
            <?php foreach ($appointments as $appointment): ?>
                <div class="appointment-row"><div><strong><?= e($appointment['patient_name']) ?></strong><div class="text-secondary small"><?= format_time($appointment['appointment_time']) ?></div></div><div class="text-secondary small"><?= e($appointment['reason']) ?></div><?= status_badge($appointment['status']) ?></div>
            <?php endforeach; ?>
            <?php if (!$appointments): ?><div class="alert alert-info">No upcoming appointments.</div><?php endif; ?>
        </div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-body p-4"><h5>Quick links</h5><a class="dashboard-link" href="<?= e(url('doctor/appointments.php')) ?>"><i class="bi bi-calendar-check"></i>Appointments</a><a class="dashboard-link" href="<?= e(url('doctor/schedule.php')) ?>"><i class="bi bi-clock"></i>Schedule</a><a class="dashboard-link" href="<?= e(url('doctor/profile.php')) ?>"><i class="bi bi-person"></i>Profile</a></div></div></div>
    </div>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
