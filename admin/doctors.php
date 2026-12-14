<?php
$pageTitle = 'Manage Doctors';
require_once __DIR__ . '/../includes/header.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $action = $_POST['action'] ?? '';
        $id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
        if ($action === 'delete' && $id) {
            try {
                $pdo->prepare('DELETE FROM users WHERE id=? AND role=?')->execute([$id, 'doctor']);
                set_flash('success', 'Doctor deleted.');
            } catch (PDOException $exception) {
                error_log('MediBook doctor delete error: ' . $exception->getMessage());
                set_flash('danger', 'Doctor cannot be deleted while appointments reference them.');
            }
        } elseif ($action === 'save') {
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $department = filter_input(INPUT_POST, 'department', FILTER_VALIDATE_INT);
            $specialization = trim($_POST['specialization'] ?? '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$department || $specialization === '' || (!$id && strlen($password) < 8)) {
                set_flash('danger', 'Please complete all required doctor fields.');
            } else {
                try {
                    $pdo->beginTransaction();
                    if ($id) {
                        $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, status=? WHERE id=? AND role='doctor'")->execute([$name, $email, trim($_POST['phone'] ?? '') ?: null, $_POST['status'] ?? 'active', $id]);
                        $pdo->prepare('UPDATE doctors SET department_id=?, specialization=?, qualification=?, experience_years=?, consultation_fee=?, bio=?, status=? WHERE user_id=?')->execute([$department, $specialization, trim($_POST['qualification'] ?? '') ?: null, (int) $_POST['experience'], (float) $_POST['fee'], trim($_POST['bio'] ?? '') ?: null, $_POST['status'] ?? 'active', $id]);
                    } else {
                        $pdo->prepare("INSERT INTO users (name,email,password,role,phone,status) VALUES (?, ?, ?, 'doctor', ?, 'active')")->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), trim($_POST['phone'] ?? '') ?: null]);
                        $id = (int) $pdo->lastInsertId();
                        $pdo->prepare('INSERT INTO doctors (user_id, department_id, specialization, qualification, experience_years, consultation_fee, bio, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$id, $department, $specialization, trim($_POST['qualification'] ?? '') ?: null, (int) $_POST['experience'], (float) $_POST['fee'], trim($_POST['bio'] ?? '') ?: null, 'active']);
                    }
                    $pdo->commit();
                    set_flash('success', 'Doctor saved.');
                } catch (PDOException $exception) {
                    $pdo->rollBack();
                    error_log('MediBook doctor save error: ' . $exception->getMessage());
                    set_flash('danger', 'Doctor could not be saved. Email may already exist.');
                }
            }
        }
    }
    redirect('admin/doctors.php');
}

$departments = $pdo->query("SELECT * FROM departments WHERE status='active' ORDER BY name")->fetchAll();
$doctors = $pdo->query("SELECT d.*, u.name,u.email,u.phone,u.status AS account_status, dep.name AS department_name FROM doctors d JOIN users u ON u.id=d.user_id JOIN departments dep ON dep.id=d.department_id ORDER BY u.name")->fetchAll();
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = null;
if ($editId) {
    $statement = $pdo->prepare("SELECT d.*, u.name,u.email,u.phone,u.status AS account_status FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.user_id=?");
    $statement->execute([$editId]);
    $edit = $statement->fetch();
}
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container">
    <h1 class="fw-bold mb-4">Manage doctors</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="row g-4"><div class="col-lg-5"><div class="card"><div class="card-body p-4"><h4><?= $edit ? 'Edit doctor' : 'Add doctor' ?></h4>
        <form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="doctor_id" value="<?= $edit ? (int) $edit['user_id'] : '' ?>">
            <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div>
            <div class="col-12"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($edit['email'] ?? '') ?>" required></div>
            <div class="col-12"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
            <?php if (!$edit): ?><div class="col-12"><label class="form-label">Password</label><input class="form-control" type="password" name="password" minlength="8" required></div><?php endif; ?>
            <div class="col-12"><label class="form-label">Department</label><select class="form-select" name="department" required><option value="">Choose</option><?php foreach ($departments as $department): ?><option value="<?= (int) $department['id'] ?>" <?= ($edit['department_id'] ?? 0) === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label">Specialization</label><input class="form-control" name="specialization" value="<?= e($edit['specialization'] ?? '') ?>" required></div>
            <div class="col-12"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e($edit['qualification'] ?? '') ?>"></div>
            <div class="col-6"><label class="form-label">Experience</label><input class="form-control" type="number" min="0" name="experience" value="<?= (int) ($edit['experience_years'] ?? 0) ?>"></div>
            <div class="col-6"><label class="form-label">Fee</label><input class="form-control" type="number" min="0" step="0.01" name="fee" value="<?= e($edit['consultation_fee'] ?? '0') ?>"></div>
            <?php if ($edit): ?><div class="col-12"><select class="form-select" name="status"><option value="active">Active</option><option value="inactive" <?= ($edit['account_status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div><?php endif; ?>
            <div class="col-12"><label class="form-label">Bio</label><textarea class="form-control" name="bio" rows="3"><?= e($edit['bio'] ?? '') ?></textarea></div>
            <div class="col-12"><button class="btn btn-primary"><?= $edit ? 'Update doctor' : 'Add doctor' ?></button><?php if ($edit): ?> <a class="btn btn-outline-secondary" href="<?= e(url('admin/doctors.php')) ?>">Cancel</a><?php endif; ?></div>
        </form>
    </div></div></div>
    <div class="col-lg-7"><div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Name</th><th>Department</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($doctors as $doctor): ?><tr><td><strong><?= e($doctor['name']) ?></strong><div class="small text-secondary"><?= e($doctor['email']) ?></div></td><td><?= e($doctor['department_name']) ?></td><td><?= status_badge($doctor['account_status']) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/doctors.php?edit=' . $doctor['user_id'])) ?>">Edit</a><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="doctor_id" value="<?= (int) $doctor['user_id'] ?>"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this doctor?')">Delete</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div></div>
</div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
