<?php
$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    redirect(current_user()['role'] . '/dashboard.php');
}

$errors = [];
$departments = $pdo->query("SELECT * FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $role = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $departmentId = filter_input(INPUT_POST, 'department', FILTER_VALIDATE_INT);
        $specialization = trim($_POST['specialization'] ?? '');

        if (strlen($name) < 2) $errors[] = 'Please enter your full name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
        if (!in_array($role, ['admin', 'doctor', 'patient'], true)) $errors[] = 'Please select an account type.';
        if ($role === 'doctor' && (!$departmentId || $specialization === '')) $errors[] = 'Doctors must select a department and specialization.';
        if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            $statement = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $statement->execute([$email]);
            if ($statement->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $statement = $pdo->prepare("INSERT INTO users (name,email,password,role,phone) VALUES (?, ?, ?, ?, ?)");
                    $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $phone ?: null]);
                    $userId = (int) $pdo->lastInsertId();
                    if ($role === 'patient') {
                        $pdo->prepare('INSERT INTO patients (user_id) VALUES (?)')->execute([$userId]);
                    } elseif ($role === 'doctor') {
                        $pdo->prepare(
                            'INSERT INTO doctors (user_id, department_id, specialization, qualification, experience_years, consultation_fee, bio, status)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                        )->execute([
                            $userId,
                            $departmentId,
                            $specialization,
                            trim($_POST['qualification'] ?? '') ?: null,
                            (int) ($_POST['experience'] ?? 0),
                            (float) ($_POST['fee'] ?? 0),
                            trim($_POST['bio'] ?? '') ?: null,
                            'active',
                        ]);
                    }
                    $pdo->commit();
                    set_flash('success', 'Registration successful. Please log in.');
                    redirect('login.php');
                } catch (Throwable $exception) {
                    $pdo->rollBack();
                    error_log('MediBook registration error: ' . $exception->getMessage());
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>
<section class="auth-section py-5"><div class="container"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
    <div class="card shadow-sm border-0"><div class="card-body p-4 p-lg-5">
        <h2 class="fw-bold mb-2">Create an account</h2>
        <p class="text-secondary mb-4">Choose your account type and register with MediBook.</p>
        <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Account type</label>
                <select class="form-select" name="role" id="register-role" required>
                    <option value="">Choose account type</option>
                    <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="doctor" <?= ($_POST['role'] ?? '') === 'doctor' ? 'selected' : '' ?>>Doctor</option>
                    <option value="patient" <?= ($_POST['role'] ?? '') === 'patient' ? 'selected' : '' ?>>Patient</option>
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Full name</label><input class="form-control" name="name" value="<?= e($_POST['name'] ?? '') ?>" required></div>
            <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
            <div class="mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($_POST['phone'] ?? '') ?>"></div>
            <div id="doctor-fields" class="row g-3 mb-3" <?= ($_POST['role'] ?? '') === 'doctor' ? '' : 'hidden' ?>>
                <div class="col-md-6">
                    <label class="form-label">Department</label>
                    <select class="form-select" name="department">
                        <option value="">Choose department</option>
                        <?php foreach ($departments as $department): ?>
                            <option value="<?= (int) $department['id'] ?>" <?= (int) ($_POST['department'] ?? 0) === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Specialization</label><input class="form-control" name="specialization" value="<?= e($_POST['specialization'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e($_POST['qualification'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label">Experience (years)</label><input class="form-control" type="number" min="0" name="experience" value="<?= e($_POST['experience'] ?? '0') ?>"></div>
                <div class="col-md-6"><label class="form-label">Consultation fee</label><input class="form-control" type="number" min="0" step="0.01" name="fee" value="<?= e($_POST['fee'] ?? '0') ?>"></div>
                <div class="col-12"><label class="form-label">Bio</label><textarea class="form-control" name="bio" rows="3"><?= e($_POST['bio'] ?? '') ?></textarea></div>
            </div>
            <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" minlength="8" required></div>
            <div class="mb-4"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="confirm_password" minlength="8" required></div>
            <button class="btn btn-primary w-100">Create account</button>
        </form>
        <p class="text-center mt-4 mb-0">Already registered? <a href="<?= e(url('login.php')) ?>">Login</a></p>
    </div></div>
</div></div></div></section>
<script>
document.querySelector('#register-role').addEventListener('change', function () {
    document.querySelector('#doctor-fields').hidden = this.value !== 'doctor';
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
