<?php
$pageTitle = 'My Appointments';
require_once __DIR__ . '/../includes/header.php';
require_role('patient');
require_once __DIR__ . '/../notifications/notification.php';

$userId = current_user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';
        $statement = $pdo->prepare("SELECT * FROM appointments WHERE id = ? AND patient_id = ? AND status IN ('pending','approved')");
        $statement->execute([$id, $userId]);
        $appointment = $statement->fetch();

        if (!$appointment) {
            set_flash('danger', 'Appointment not found or cannot be changed.');
        } elseif ($action === 'cancel') {
            $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$id]);
            $doctor = $pdo->prepare("SELECT u.name FROM users u JOIN doctors d ON d.user_id=u.id WHERE d.user_id=?");
            $doctor->execute([(int) $appointment['doctor_id']]);
            $doctorName = (string) $doctor->fetchColumn();
            $message = "MediBook: Your appointment with {$doctorName} on "
                . format_date($appointment['appointment_date']) . ' at '
                . format_time($appointment['appointment_time']) . ' has been cancelled.';
            $key = 'cancel:' . $id . ':' . date('YmdHis') . ':';
            $emailResult = send_notification($pdo, $userId, 'email', 'cancelled', 'MediBook appointment cancelled', $message, $key . 'email', $id);
            $smsResult = send_notification($pdo, $userId, 'sms', 'cancelled', '', $message, $key . 'sms', $id);
            $deliveryErrors = [];
            if (!$emailResult['success']) $deliveryErrors[] = 'email';
            if (!$smsResult['success']) $deliveryErrors[] = 'SMS';
            set_flash(
                $deliveryErrors ? 'warning' : 'success',
                $deliveryErrors
                    ? 'Appointment cancelled. Delivery failed for: ' . implode(', ', $deliveryErrors) . '.'
                    : 'Appointment cancelled and notifications sent.'
            );
        } elseif ($action === 'reschedule') {
            $date = $_POST['date'] ?? '';
            $time = $date && !empty($_POST['time'])
                ? date('H:i:s', strtotime($_POST['time']))
                : '';
            if (is_slot_available($pdo, (int) $appointment['doctor_id'], $date, $time)) {
                $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, status = 'pending' WHERE id = ?")->execute([$date, $time, $id]);
                $doctor = $pdo->prepare("SELECT u.name FROM users u JOIN doctors d ON d.user_id=u.id WHERE d.user_id=?");
                $doctor->execute([(int) $appointment['doctor_id']]);
                $doctorName = (string) $doctor->fetchColumn();
                $message = "MediBook: Your appointment with {$doctorName} has been rescheduled to "
                    . format_date($date) . ' at ' . format_time($time) . '. Awaiting doctor approval.';
                $key = 'reschedule:' . $id . ':' . $date . ':' . $time . ':';
                $emailResult = send_notification($pdo, $userId, 'email', 'rescheduled', 'MediBook appointment rescheduled', $message, $key . 'email', $id);
                $smsResult = send_notification($pdo, $userId, 'sms', 'rescheduled', '', $message, $key . 'sms', $id);
                $deliveryErrors = [];
                if (!$emailResult['success']) $deliveryErrors[] = 'email';
                if (!$smsResult['success']) $deliveryErrors[] = 'SMS';
                set_flash(
                    $deliveryErrors ? 'warning' : 'success',
                    $deliveryErrors
                        ? 'Appointment rescheduled. Delivery failed for: ' . implode(', ', $deliveryErrors) . '.'
                        : 'Appointment rescheduled and notifications sent.'
                );
            } else {
                set_flash('danger', 'That date and time is unavailable.');
            }
        }
    }
    redirect('patient/my-appointments.php');
}

$statement = $pdo->prepare(
    "SELECT a.*, u.name AS doctor_name, d.specialization
     FROM appointments a
     JOIN doctors doc ON doc.user_id = a.doctor_id
     JOIN users u ON u.id = doc.user_id
     JOIN doctors d ON d.user_id = a.doctor_id
     WHERE a.patient_id = ? AND a.status IN ('pending','approved')
     ORDER BY a.appointment_date, a.appointment_time"
);
$statement->execute([$userId]);
$appointments = $statement->fetchAll();
?>
<section class="dashboard-section py-5"><div class="container">
    <h1 class="fw-bold mb-4">My appointments</h1>
    <?php $flash = flash(); if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php foreach ($appointments as $appointment): ?>
        <div class="card mb-3"><div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-3">
                <div><h5><?= e($appointment['doctor_name']) ?></h5><p class="text-primary mb-1"><?= e($appointment['specialization']) ?></p><p class="mb-0"><?= format_date($appointment['appointment_date']) ?> at <?= format_time($appointment['appointment_time']) ?></p></div>
                <?= status_badge($appointment['status']) ?>
            </div>
            <p class="text-secondary mt-3 mb-3"><strong>Reason:</strong> <?= e($appointment['reason']) ?></p>
            <div class="d-flex gap-2">
                <form method="post"><?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-outline-danger" onclick="return confirm('Cancel this appointment?')">Cancel</button></form>
                <button class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#reschedule-<?= (int) $appointment['id'] ?>">Reschedule</button>
                <a class="btn btn-outline-secondary" href="<?= e(url('patient/appointment-confirmation.php?id=' . $appointment['id'])) ?>">Confirmation</a>
            </div>
            <div class="collapse mt-3" id="reschedule-<?= (int) $appointment['id'] ?>">
                <form method="post" class="row g-3">
                    <?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>"><input type="hidden" name="action" value="reschedule">
                    <div class="col-md-5"><input class="form-control" type="date" name="date" min="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-md-5"><input class="form-control" type="time" name="time" required></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100">Save</button></div>
                </form>
            </div>
        </div></div>
    <?php endforeach; ?>
    <?php if (!$appointments): ?><div class="alert alert-info">You have no active appointments.</div><?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
