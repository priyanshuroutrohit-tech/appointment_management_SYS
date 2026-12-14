<?php
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $action = $_POST['action'] ?? '';
        $id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $role = $_POST['role'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $status = $_POST['status'] ?? 'active';
        $departmentId = filter_input(INPUT_POST, 'department', FILTER_VALIDATE_INT);
        $specialization = trim($_POST['specialization'] ?? '');

        if ($action === 'delete' && $id) {
            try {
                $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
                set_flash('success', 'User deleted.');
            } catch (PDOException $exception) {
                error_log('MediBook user delete error: ' . $exception->getMessage());
                set_flash('danger', 'User cannot be deleted while linked records exist.');
            }
        } elseif ($action === 'save') {
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['admin','doctor','patient'], true) || !in_array($status, ['active','inactive'], true) || (!$id && strlen($password) < 8) || ($role === 'doctor' && (!$departmentId || $specialization === ''))) {
                set_flash('danger', 'Please complete all required fields.');
            } else {
                try {
                    $pdo->beginTransaction();
                    if ($id) {
                        $current = $pdo->prepare('SELECT role FROM users WHERE id=?');
                        $current->execute([$id]);
                        $oldRole = $current->fetchColumn();

                        if ($oldRole && $oldRole !== $role) {
                            $appointmentCount = $pdo->prepare(
                                "SELECT COUNT(*) FROM appointments WHERE " . ($oldRole === 'doctor' ? 'doctor_id' : 'patient_id') . '=?'
                            );
                            $appointmentCount->execute([$id]);
                            if ((int) $appointmentCount->fetchColumn() > 0) {
                                throw new RuntimeException('role_change_with_appointments');
                            }
                            if ($oldRole === 'doctor') {
                                $pdo->prepare('DELETE FROM doctors WHERE user_id=?')->execute([$id]);
                            } elseif ($oldRole === 'patient') {
                                $pdo->prepare('DELETE FROM patients WHERE user_id=?')->execute([$id]);
                            }
                        }

                        $passwordSql = $password !== '' ? ', password=?' : '';
                        $params = [$name, $email, trim($_POST['phone'] ?? '') ?: null, $role, $status];
                        if ($password !== '') $params[] = password_hash($password, PASSWORD_DEFAULT);
                        $params[] = $id;
                        $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, role=?, status=?{$passwordSql} WHERE id=?")->execute($params);
                    } else {
                        $pdo->prepare('INSERT INTO users (name,email,password,role,phone,status) VALUES (?, ?, ?, ?, ?, ?)')
                            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, trim($_POST['phone'] ?? '') ?: null, $status]);
                        $id = (int) $pdo->lastInsertId();
                    }

                    if ($role === 'doctor') {
                        $pdo->prepare(
                            "INSERT INTO doctors (user_id,department_id,specialization,qualification,experience_years,consultation_fee,bio,status)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE department_id=VALUES(department_id),specialization=VALUES(specialization),
                             qualification=VALUES(qualification),experience_years=VALUES(experience_years),
                             consultation_fee=VALUES(consultation_fee),bio=VALUES(bio),status=VALUES(status)"
                        )->execute([
                            $id,
                            $departmentId,
                            $specialization,
                            trim($_POST['qualification'] ?? '') ?: null,
                            (int) ($_POST['experience'] ?? 0),
                            (float) ($_POST['fee'] ?? 0),
                            trim($_POST['bio'] ?? '') ?: null,
                            $status,
                        ]);
                    } elseif ($role === 'patient') {
                        $pdo->prepare(
                            "INSERT INTO patients (user_id,date_of_birth,gender,address,blood_group,emergency_contact)
                             VALUES (?, ?, ?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE date_of_birth=VALUES(date_of_birth),gender=VALUES(gender),
                             address=VALUES(address),blood_group=VALUES(blood_group),emergency_contact=VALUES(emergency_contact)"
                        )->execute([
                            $id,
                            $_POST['date_of_birth'] ?: null,
                            $_POST['gender'] ?: null,
                            trim($_POST['address'] ?? '') ?: null,
                            trim($_POST['blood_group'] ?? '') ?: null,
                            trim($_POST['emergency_contact'] ?? '') ?: null,
                        ]);
                    }

                    $pdo->commit();
                    set_flash('success', 'User saved.');
                } catch (RuntimeException $exception) {
                    $pdo->rollBack();
                    set_flash('danger', $exception->getMessage() === 'role_change_with_appointments'
                        ? 'The account role cannot be changed while appointments reference it.'
                        : 'User could not be saved.');
                } catch (PDOException $exception) {
                    $pdo->rollBack();
                    error_log('MediBook user save error: ' . $exception->getMessage());
                    set_flash('danger', 'User could not be saved. Email may already exist.');
                }
            }
        }
    }
    redirect('admin/users.php');
}

$departments = $pdo->query("SELECT * FROM departments WHERE status='active' ORDER BY name")->fetchAll();
$users = $pdo->query("SELECT u.*, d.department_id,d.specialization,d.qualification,d.experience_years,d.consultation_fee,d.bio,p.date_of_birth,p.gender,p.address,p.blood_group,p.emergency_contact FROM users u LEFT JOIN doctors d ON d.user_id=u.id LEFT JOIN patients p ON p.user_id=u.id ORDER BY u.name")->fetchAll();
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = null;
if ($editId) {
    $statement = $pdo->prepare("SELECT u.*, d.department_id,d.specialization,d.qualification,d.experience_years,d.consultation_fee,d.bio,p.date_of_birth,p.gender,p.address,p.blood_group,p.emergency_contact FROM users u LEFT JOIN doctors d ON d.user_id=u.id LEFT JOIN patients p ON p.user_id=u.id WHERE u.id=?");
    $statement->execute([$editId]);
    $edit = $statement->fetch();
}
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container">
    <h1 class="fw-bold mb-4">Manage users</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-5"><div class="card"><div class="card-body p-4">
            <h4><?= $edit ? 'Edit user' : 'Add user' ?></h4>
            <form method="post" class="row g-3">
                <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="user_id" value="<?= $edit ? (int) $edit['id'] : '' ?>">
                <div class="col-12"><label class="form-label">Account type</label><select class="form-select" name="role" id="user-role" required><option value="">Choose account type</option><?php foreach (['admin','doctor','patient'] as $role): ?><option value="<?= $role ?>" <?= ($edit['role'] ?? '') === $role ? 'selected' : '' ?>><?= ucfirst($role) ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div>
                <div class="col-12"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($edit['email'] ?? '') ?>" required></div>
                <div class="col-12"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
                <div class="col-12"><label class="form-label"><?= $edit ? 'New password (leave blank to keep)' : 'Password' ?></label><input class="form-control" type="password" name="password" minlength="8" <?= $edit ? '' : 'required' ?>></div>
                <div class="col-12"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Active</option><option value="inactive" <?= ($edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
                <div id="doctor-user-fields" class="row g-3" <?= ($edit['role'] ?? '') === 'doctor' ? '' : 'hidden' ?>>
                    <div class="col-12"><label class="form-label">Department</label><select class="form-select" name="department"><option value="">Choose department</option><?php foreach ($departments as $department): ?><option value="<?= (int) $department['id'] ?>" <?= (int) ($edit['department_id'] ?? 0) === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-12"><label class="form-label">Specialization</label><input class="form-control" name="specialization" value="<?= e($edit['specialization'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e($edit['qualification'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Experience</label><input class="form-control" type="number" min="0" name="experience" value="<?= (int) ($edit['experience_years'] ?? 0) ?>"></div>
                    <div class="col-6"><label class="form-label">Fee</label><input class="form-control" type="number" min="0" step="0.01" name="fee" value="<?= e($edit['consultation_fee'] ?? '0') ?>"></div>
                    <div class="col-12"><label class="form-label">Bio</label><textarea class="form-control" name="bio" rows="3"><?= e($edit['bio'] ?? '') ?></textarea></div>
                </div>
                <div id="patient-user-fields" class="row g-3" <?= ($edit['role'] ?? '') === 'patient' ? '' : 'hidden' ?>>
                    <div class="col-6"><label class="form-label">Date of birth</label><input class="form-control" type="date" name="date_of_birth" value="<?= e($edit['date_of_birth'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Gender</label><select class="form-select" name="gender"><option value="">Choose</option><?php foreach (['male','female','other'] as $gender): ?><option value="<?= $gender ?>" <?= ($edit['gender'] ?? '') === $gender ? 'selected' : '' ?>><?= ucfirst($gender) ?></option><?php endforeach; ?></select></div>
                    <div class="col-6"><label class="form-label">Blood group</label><input class="form-control" name="blood_group" value="<?= e($edit['blood_group'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Emergency contact</label><input class="form-control" name="emergency_contact" value="<?= e($edit['emergency_contact'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2"><?= e($edit['address'] ?? '') ?></textarea></div>
                </div>
                <div class="col-12"><button class="btn btn-primary"><?= $edit ? 'Update user' : 'Add user' ?></button><?php if ($edit): ?> <a class="btn btn-outline-secondary" href="<?= e(url('admin/users.php')) ?>">Cancel</a><?php endif; ?></div>
            </form>
        </div></div></div>
        <div class="col-lg-7"><div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Name</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($users as $user): ?><tr><td><strong><?= e($user['name']) ?></strong><div class="small text-secondary"><?= e($user['email']) ?></div></td><td><?= ucfirst($user['role']) ?></td><td><?= status_badge($user['status']) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/users.php?edit=' . $user['id'])) ?>">Edit</a><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this user?')">Delete</button></form></td></tr><?php endforeach; ?>
        </tbody></table></div></div></div>
    </div>
</div></section>
<script>
document.querySelector('#user-role').addEventListener('change', function () {
    document.querySelector('#doctor-user-fields').hidden = this.value !== 'doctor';
    document.querySelector('#patient-user-fields').hidden = this.value !== 'patient';
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
