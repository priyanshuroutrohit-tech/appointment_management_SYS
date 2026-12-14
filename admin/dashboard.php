<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_role('admin');

$stats = [
    'doctors' => $pdo->query("SELECT COUNT(*) FROM doctors WHERE status='active'")->fetchColumn(),
    'patients' => $pdo->query("SELECT COUNT(*) FROM users WHERE role='patient' AND status='active'")->fetchColumn(),
    'appointments' => $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn(),
];
$recent = $pdo->query(
    "SELECT a.*, pu.name AS patient_name, du.name AS doctor_name
     FROM appointments a
     JOIN users pu ON pu.id = a.patient_id
     JOIN users du ON du.id = a.doctor_id
     ORDER BY a.created_at DESC LIMIT 8"
)->fetchAll();
?>
<section class="dashboard-section py-5"><div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="fw-bold mb-1">Admin dashboard</h1><p class="text-secondary mb-0">Hospital appointment overview</p></div></div>
    <div class="row g-4 mb-5">
        <div class="col-sm-6 col-xl-3"><div class="stat-card"><span>Active doctors</span><strong><?= (int) $stats['doctors'] ?></strong></div></div>
        <div class="col-sm-6 col-xl-3"><div class="stat-card success"><span>Patients</span><strong><?= (int) $stats['patients'] ?></strong></div></div>
        <div class="col-sm-6 col-xl-3"><div class="stat-card"><span>Total appointments</span><strong><?= (int) $stats['appointments'] ?></strong></div></div>
        <div class="col-sm-6 col-xl-3"><div class="stat-card danger"><span>Pending requests</span><strong><?= (int) $stats['pending'] ?></strong></div></div>
    </div>
    <div class="row g-4">
        <div class="col-lg-8"><div class="card"><div class="card-body p-4"><h4 class="mb-4">Recent appointments</h4>
            <?php foreach ($recent as $appointment): ?><div class="appointment-row"><div><strong><?= e($appointment['patient_name']) ?></strong><div class="small text-secondary">with <?= e($appointment['doctor_name']) ?></div></div><div class="small"><?= format_date($appointment['appointment_date']) ?> · <?= format_time($appointment['appointment_time']) ?></div><?= status_badge($appointment['status']) ?></div><?php endforeach; ?>
            <?php if (!$recent): ?><div class="alert alert-info">No appointments yet.</div><?php endif; ?>
        </div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-body p-4"><h5>Management</h5>
            <a class="dashboard-link" href="<?= e(url('admin/doctors.php')) ?>"><i class="bi bi-person-badge"></i>Doctors</a>
            <a class="dashboard-link" href="<?= e(url('admin/users.php')) ?>"><i class="bi bi-person-gear"></i>Users & account types</a>
            <a class="dashboard-link" href="<?= e(url('admin/patients.php')) ?>"><i class="bi bi-person-hearts"></i>Patients</a>
            <a class="dashboard-link" href="<?= e(url('admin/departments.php')) ?>"><i class="bi bi-hospital"></i>Departments</a>
            <a class="dashboard-link" href="<?= e(url('admin/appointments.php')) ?>"><i class="bi bi-calendar-check"></i>Appointments</a>
            <a class="dashboard-link" href="<?= e(url('admin/schedules.php')) ?>"><i class="bi bi-clock"></i>Schedules</a>
            <a class="dashboard-link" href="<?= e(url('admin/reports.php')) ?>"><i class="bi bi-bar-chart"></i>Reports</a>
            <a class="dashboard-link" href="<?= e(url('admin/notifications.php')) ?>"><i class="bi bi-bell"></i>Notifications</a>
        </div></div></div>
    </div>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
