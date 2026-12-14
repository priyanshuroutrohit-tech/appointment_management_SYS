<?php
$pageTitle = 'Appointment History';
require_once __DIR__ . '/../includes/header.php';
require_role('patient');
$statement = $pdo->prepare(
    "SELECT a.*, u.name AS doctor_name, d.specialization
     FROM appointments a
     JOIN doctors doc ON doc.user_id = a.doctor_id
     JOIN users u ON u.id = doc.user_id
     JOIN doctors d ON d.user_id = a.doctor_id
     WHERE a.patient_id = ? AND a.status IN ('completed','cancelled','rejected')
     ORDER BY a.appointment_date DESC"
);
$statement->execute([current_user()['id']]);
$appointments = $statement->fetchAll();
?>
<section class="dashboard-section py-5"><div class="container">
    <h1 class="fw-bold mb-4">Appointment history</h1>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Doctor</th><th>Specialization</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($appointments as $appointment): ?><tr><td><?= e($appointment['doctor_name']) ?></td><td><?= e($appointment['specialization']) ?></td><td><?= format_date($appointment['appointment_date']) ?></td><td><?= format_time($appointment['appointment_time']) ?></td><td><?= status_badge($appointment['status']) ?></td></tr><?php endforeach; ?>
        <?php if (!$appointments): ?><tr><td colspan="5" class="text-center text-secondary py-4">No appointment history yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div></div>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
