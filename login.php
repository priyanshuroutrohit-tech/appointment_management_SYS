<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    redirect(current_user()['role'] . '/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';
        $allowedRoles = ['admin', 'doctor', 'patient'];

        if (!in_array($role, $allowedRoles, true)) {
            $error = 'Please select a login type.';
        } else {
            $statement = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ? AND status = 'active'");
            $statement->execute([$email, $role]);
            $user = $statement->fetch();

            if ($user && password_verify($password, $user['password'])) {
                login_user($user);
                redirect($user['role'] . '/dashboard.php');
            }
            $error = 'Incorrect email, password, or login type.';
        }
    }
}
$flash = flash();
?>
<section class="auth-section py-5"><div class="container"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
    <div class="card shadow-sm border-0"><div class="card-body p-4 p-lg-5">
        <h2 class="fw-bold mb-2">Welcome back</h2>
        <p class="text-secondary mb-4">Login to your MediBook account.</p>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Login type</label>
                <select class="form-select" name="role" required>
                    <option value="">Choose login type</option>
                    <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="doctor" <?= ($_POST['role'] ?? '') === 'doctor' ? 'selected' : '' ?>>Doctor</option>
                    <option value="patient" <?= ($_POST['role'] ?? '') === 'patient' ? 'selected' : '' ?>>Patient</option>
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
            <div class="mb-4"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
            <button class="btn btn-primary w-100">Login</button>
        </form>
        <p class="text-center mt-4 mb-0">New patient? <a href="<?= e(url('register.php')) ?>">Create account</a></p>
    </div></div>
</div></div></div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
