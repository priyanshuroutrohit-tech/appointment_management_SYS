<?php
$pageTitle = 'Doctor Appointments';
require_once __DIR__ . '/../includes/header.php';
require_role('doctor');
$doctorId = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';
        $allowed = ['approve' => 'approved', 'reject' => 'rejected', 'complete' => 'completed'];
        if (isset($allowed[$action])) {
            $statement = $pdo->prepare("UPDATE appointments SET status = ?, doctor_notes = ? WHERE id = ? AND doctor_id = ?");
            $statement->execute([$allowed[$action], trim($_POST['notes'] ?? '') ?: null, $id, $doctorId]);
            set_flash('success', 'Appointment updated.');
        }
    }
    redirect('doctor/appointments.php');
}

$statement = $pdo->prepare(
    "SELECT a.*, u.name AS patient_name, u.phone, p.date_of_birth, p.gender, p.blood_group
     FROM appointments a
     JOIN patients p ON p.user_id = a.patient_id
     JOIN users u ON u.id = p.user_id
     WHERE a.doctor_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);
$statement->execute([$doctorId]);
$appointments = $statement->fetchAll();
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container">
    <h1 class="fw-bold mb-4">Appointments</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php foreach ($appointments as $appointment): ?>
        <div class="card mb-3"><div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-3"><div><h5><?= e($appointment['patient_name']) ?></h5><p class="text-secondary mb-1"><?= format_date($appointment['appointment_date']) ?> at <?= format_time($appointment['appointment_time']) ?></p><p class="mb-0"><strong>Reason:</strong> <?= e($appointment['reason']) ?></p></div><?= status_badge($appointment['status']) ?></div>
            <div class="small text-secondary mt-3">Phone: <?= e($appointment['phone']) ?> · DOB: <?= format_date($appointment['date_of_birth']) ?> · Blood group: <?= e($appointment['blood_group']) ?></div>
            <?php if ($appointment['status'] === 'pending'): ?>
                <form method="post" class="mt-3"><input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>"><?= csrf_field() ?><div class="input-group"><input class="form-control" name="notes" placeholder="Optional notes"><button class="btn btn-success" name="action" value="approve">Approve</button><button class="btn btn-outline-danger" name="action" value="reject">Reject</button></div></form>
            <?php elseif ($appointment['status'] === 'approved'): ?>
                <form method="post" class="mt-3"><input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><button class="btn btn-primary">Mark completed</button></form>
            <?php endif; ?>
        </div></div>
    <?php endforeach; ?>
    <?php if (!$appointments): ?><div class="alert alert-info">No appointments found.</div><?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
