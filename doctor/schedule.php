<?php
$pageTitle = 'Doctor Schedule';
require_once __DIR__ . '/../includes/header.php';
require_role('doctor');
$doctorId = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'save_schedule') {
            $day = $_POST['day'] ?? '';
            $start = $_POST['start'] ?? '';
            $end = $_POST['end'] ?? '';
            $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT);
            $breakStart = $_POST['break_start'] ?: null;
            $breakEnd = $_POST['break_end'] ?: null;
            $validDays = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            if (in_array($day, $validDays, true) && preg_match('/^\d{2}:\d{2}$/', $start) && preg_match('/^\d{2}:\d{2}$/', $end) && $duration >= 10 && $end > $start) {
                $statement = $pdo->prepare(
                    "INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration, break_start, break_end)
                     VALUES (?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE start_time=VALUES(start_time), end_time=VALUES(end_time), slot_duration=VALUES(slot_duration), break_start=VALUES(break_start), break_end=VALUES(break_end)"
                );
                $statement->execute([$doctorId, $day, $start, $end, $duration, $breakStart, $breakEnd]);
                set_flash('success', 'Schedule saved.');
            } else {
                set_flash('danger', 'Please enter a valid schedule.');
            }
        } elseif ($action === 'add_leave') {
            $date = $_POST['leave_date'] ?? '';
            if (is_valid_date($date) && $date >= date('Y-m-d')) {
                $statement = $pdo->prepare('INSERT INTO doctor_leaves (doctor_id, leave_date, reason) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE reason=VALUES(reason)');
                $statement->execute([$doctorId, $date, trim($_POST['reason'] ?? '') ?: null]);
                set_flash('success', 'Unavailable date added.');
            }
        } elseif ($action === 'delete_leave') {
            $id = filter_input(INPUT_POST, 'leave_id', FILTER_VALIDATE_INT);
            $pdo->prepare('DELETE FROM doctor_leaves WHERE id = ? AND doctor_id = ?')->execute([$id, $doctorId]);
            set_flash('success', 'Unavailable date removed.');
        }
    }
    redirect('doctor/schedule.php');
}

$schedules = $pdo->prepare('SELECT * FROM doctor_schedules WHERE doctor_id = ? ORDER BY FIELD(day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")');
$schedules->execute([$doctorId]);
$scheduleRows = $schedules->fetchAll();
$leaves = $pdo->prepare('SELECT * FROM doctor_leaves WHERE doctor_id = ? AND leave_date >= CURDATE() ORDER BY leave_date');
$leaves->execute([$doctorId]);
$leaveRows = $leaves->fetchAll();
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container">
    <h1 class="fw-bold mb-4">Availability and schedule</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-7"><div class="card"><div class="card-body p-4"><h4>Working hours</h4>
            <form method="post" class="row g-3 mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="save_schedule">
                <div class="col-md-4"><select class="form-select" name="day" required><?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day): ?><option><?= $day ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><input class="form-control" type="time" name="start" required></div>
                <div class="col-md-4"><input class="form-control" type="time" name="end" required></div>
                <div class="col-md-4"><input class="form-control" type="number" name="duration" min="10" max="120" value="30" required></div>
                <div class="col-md-4"><input class="form-control" type="time" name="break_start"></div>
                <div class="col-md-4"><input class="form-control" type="time" name="break_end"></div>
                <div class="col-12"><button class="btn btn-primary">Save schedule</button></div>
            </form>
            <?php foreach ($scheduleRows as $schedule): ?><div class="appointment-row"><div><strong><?= e($schedule['day_of_week']) ?></strong><div class="small text-secondary"><?= format_time($schedule['start_time']) ?> - <?= format_time($schedule['end_time']) ?></div></div><span class="badge bg-primary"><?= (int) $schedule['slot_duration'] ?> min slots</span></div><?php endforeach; ?>
        </div></div></div>
        <div class="col-lg-5"><div class="card"><div class="card-body p-4"><h4>Unavailable dates</h4>
            <form method="post" class="row g-2 mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="add_leave"><div class="col-6"><input class="form-control" type="date" name="leave_date" min="<?= date('Y-m-d') ?>" required></div><div class="col-6"><input class="form-control" name="reason" placeholder="Reason"></div><div class="col-12"><button class="btn btn-outline-primary">Add unavailable date</button></div></form>
            <?php foreach ($leaveRows as $leave): ?><div class="appointment-row"><div><strong><?= format_date($leave['leave_date']) ?></strong><div class="small text-secondary"><?= e($leave['reason']) ?></div></div><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_leave"><input type="hidden" name="leave_id" value="<?= (int) $leave['id'] ?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></div><?php endforeach; ?>
        </div></div></div>
    </div>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
