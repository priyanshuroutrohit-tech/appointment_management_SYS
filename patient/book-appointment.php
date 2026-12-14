<?php
$pageTitle = 'Book Appointment';
require_once __DIR__ . '/../includes/header.php';
require_role('patient');

$departments = $pdo->query("SELECT * FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();
$selectedDepartment = filter_input(INPUT_GET, 'department', FILTER_VALIDATE_INT) ?: '';
$selectedDoctor = filter_input(INPUT_GET, 'doctor', FILTER_VALIDATE_INT) ?: '';
if ($selectedDoctor && !$selectedDepartment) {
    $doctorStatement = $pdo->prepare('SELECT department_id FROM doctors WHERE user_id = ?');
    $doctorStatement->execute([$selectedDoctor]);
    $selectedDepartment = (int) ($doctorStatement->fetchColumn() ?: 0);
}
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container">
    <div class="mb-4"><h1 class="fw-bold">Book an appointment</h1><p class="text-secondary">Select a department, doctor, date and available time slot.</p></div>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="card shadow-sm border-0"><div class="card-body p-4 p-lg-5">
        <form id="booking-form">
            <?= csrf_field() ?>
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Department</label>
                    <select class="form-select" id="department" name="department" required>
                        <option value="">Choose department</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= (int) $department['id'] ?>" <?= $selectedDepartment === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Doctor</label>
                    <select class="form-select" id="doctor" name="doctor" required>
                        <option value="">Choose doctor</option>
                        <?php if ($selectedDoctor): ?><option value="<?= (int) $selectedDoctor ?>" selected>Selected doctor</option><?php endif; ?>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Appointment date</label><input class="form-control" type="date" id="appointment-date" name="date" min="<?= date('Y-m-d') ?>" required></div>
                <div class="col-md-6"><label class="form-label">Available time slot</label><select class="form-select" id="appointment-time" name="time" required><option value="">Choose date and doctor</option></select></div>
                <div class="col-12"><label class="form-label">Reason for visit</label><textarea class="form-control" name="reason" rows="4" minlength="5" required></textarea></div>
                <div class="col-12"><button class="btn btn-primary btn-lg" type="submit">Confirm appointment</button></div>
            </div>
        </form>
        <div id="booking-result" class="mt-4"></div>
    </div></div>
</div></section>
<script>
window.BOOKING_CONFIG = {
    baseUrl: <?= json_encode(url('ajax')) ?>,
    selectedDoctor: <?= json_encode($selectedDoctor) ?>
};
</script>
<script src="<?= e(url('assets/js/booking.js')) ?>"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
