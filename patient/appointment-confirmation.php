<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('patient');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = $pdo->prepare(
    "SELECT a.*, pu.name AS patient_name, pu.email, du.name AS doctor_name, d.specialization
     FROM appointments a
     JOIN users pu ON pu.id=a.patient_id
     JOIN users du ON du.id=a.doctor_id
     JOIN doctors d ON d.user_id=a.doctor_id
     WHERE a.id=? AND a.patient_id=?"
);
$statement->execute([$id, current_user()['id']]);
$appointment = $statement->fetch();

if (!$appointment) {
    set_flash('danger', 'Appointment confirmation not found.');
    redirect('patient/my-appointments.php');
}

if (isset($_GET['download'])) {
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Disposition: attachment; filename="medibook-appointment-' . $id . '.txt"');
    echo "MEDIBOOK APPOINTMENT CONFIRMATION\n";
    echo "Appointment ID: {$appointment['id']}\n";
    echo "Patient: {$appointment['patient_name']}\n";
    echo "Doctor: {$appointment['doctor_name']}\n";
    echo "Specialization: {$appointment['specialization']}\n";
    echo "Date: " . format_date($appointment['appointment_date']) . "\n";
    echo "Time: " . format_time($appointment['appointment_time']) . "\n";
    echo "Status: " . appointment_status($appointment['status']) . "\n";
    echo "Reason: {$appointment['reason']}\n";
    exit;
}

$pageTitle = 'Appointment Confirmation';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="dashboard-section py-5"><div class="container"><div class="row justify-content-center"><div class="col-lg-7">
    <div class="card p-4 p-lg-5">
        <div class="text-center mb-4"><i class="bi bi-heart-pulse-fill display-4 text-primary"></i><h1 class="h3 mt-3">Appointment confirmation</h1></div>
        <dl class="row">
            <dt class="col-sm-4">Appointment ID</dt><dd class="col-sm-8"><?= (int) $appointment['id'] ?></dd>
            <dt class="col-sm-4">Patient</dt><dd class="col-sm-8"><?= e($appointment['patient_name']) ?></dd>
            <dt class="col-sm-4">Doctor</dt><dd class="col-sm-8"><?= e($appointment['doctor_name']) ?></dd>
            <dt class="col-sm-4">Specialization</dt><dd class="col-sm-8"><?= e($appointment['specialization']) ?></dd>
            <dt class="col-sm-4">Date</dt><dd class="col-sm-8"><?= format_date($appointment['appointment_date']) ?></dd>
            <dt class="col-sm-4">Time</dt><dd class="col-sm-8"><?= format_time($appointment['appointment_time']) ?></dd>
            <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= status_badge($appointment['status']) ?></dd>
            <dt class="col-sm-4">Reason</dt><dd class="col-sm-8"><?= e($appointment['reason']) ?></dd>
        </dl>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="<?= e(url('patient/appointment-confirmation.php?id=' . $appointment['id'] . '&download=1')) ?>">Download confirmation</a>
            <button class="btn btn-outline-primary" onclick="window.print()">Print</button>
        </div>
    </div>
</div></div></div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
