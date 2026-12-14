<?php
$pageTitle = 'Manage Patients';
require_once __DIR__ . '/../includes/header.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($id && in_array($status, ['active','inactive'], true)) {
        $pdo->prepare("UPDATE users SET status=? WHERE id=? AND role='patient'")->execute([$status, $id]);
        set_flash('success', 'Patient status updated.');
    }
    redirect('admin/patients.php');
}
$patients = $pdo->query("SELECT u.*, p.date_of_birth,p.gender,p.blood_group FROM users u JOIN patients p ON p.user_id=u.id WHERE u.role='patient' ORDER BY u.name")->fetchAll();
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container"><h1 class="fw-bold mb-4">Manage patients</h1><?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Gender</th><th>Status</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($patients as $patient): ?><tr><td><?= e($patient['name']) ?></td><td><?= e($patient['email']) ?></td><td><?= e($patient['phone']) ?></td><td><?= e(ucfirst((string) $patient['gender'])) ?></td><td><?= status_badge($patient['status']) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int) $patient['id'] ?>"><input type="hidden" name="status" value="<?= $patient['status'] === 'active' ? 'inactive' : 'active' ?>"><button class="btn btn-sm btn-outline-primary"><?= $patient['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
