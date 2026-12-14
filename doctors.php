<?php
$pageTitle = 'Doctors';
require_once __DIR__ . '/includes/header.php';

$search = trim($_GET['search'] ?? '');
$departmentId = filter_input(INPUT_GET, 'department', FILTER_VALIDATE_INT);
$params = [];
$where = ["d.status = 'active'", "u.status = 'active'"];

if ($search !== '') {
    $where[] = '(u.name LIKE ? OR d.specialization LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($departmentId) {
    $where[] = 'd.department_id = ?';
    $params[] = $departmentId;
}

$stmt = $pdo->prepare(
    "SELECT d.*, u.name, dep.name AS department_name
     FROM doctors d
     JOIN users u ON u.id = d.user_id
     JOIN departments dep ON dep.id = d.department_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY u.name"
);
$stmt->execute($params);
$doctors = $stmt->fetchAll();
$departments = $pdo->query("SELECT * FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();
?>
<section class="page-header py-5">
    <div class="container"><h1 class="fw-bold">Find a doctor</h1><p class="text-secondary mb-0">Search by name, specialization or department.</p></div>
</section>
<section class="py-5">
    <div class="container">
        <form class="row g-3 mb-5" method="get">
            <div class="col-md-5"><input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Doctor name or specialization"></div>
            <div class="col-md-5">
                <select class="form-select" name="department">
                    <option value="">All departments</option>
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= (int) $department['id'] ?>" <?= $departmentId === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
        </form>
        <div class="row g-4">
            <?php if (!$doctors): ?>
                <div class="col-12"><div class="alert alert-info">No doctors match your search.</div></div>
            <?php endif; ?>
            <?php foreach ($doctors as $doctor): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 doctor-card">
                        <div class="card-body p-4">
                            <div class="doctor-avatar mb-3"><i class="bi bi-person-fill"></i></div>
                            <h5><?= e($doctor['name']) ?></h5>
                            <p class="text-primary mb-1"><?= e($doctor['specialization']) ?></p>
                            <p class="small text-secondary"><?= e($doctor['department_name']) ?> · <?= (int) $doctor['experience_years'] ?> years experience</p>
                            <p class="small"><?= e($doctor['qualification']) ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>₹<?= e(number_format((float) $doctor['consultation_fee'], 2)) ?></strong>
                                <a class="btn btn-primary" href="<?= e(url('patient/book-appointment.php?doctor=' . $doctor['user_id'])) ?>">Book</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
