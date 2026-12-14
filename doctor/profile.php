<?php
$pageTitle = 'Doctor Profile';
require_once __DIR__ . '/../includes/header.php';
require_role('doctor');
$doctorId = current_user()['id'];
$statement = $pdo->prepare("SELECT u.*, d.*, dep.name AS department_name FROM users u JOIN doctors d ON d.user_id=u.id JOIN departments dep ON dep.id=d.department_id WHERE u.id=?");
$statement->execute([$doctorId]);
$profile = $statement->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET name=?, phone=? WHERE id=?')->execute([trim($_POST['name'] ?? ''), trim($_POST['phone'] ?? '') ?: null, $doctorId]);
        $pdo->prepare('UPDATE doctors SET specialization=?, qualification=?, experience_years=?, consultation_fee=?, bio=? WHERE user_id=?')->execute([
            trim($_POST['specialization'] ?? ''),
            trim($_POST['qualification'] ?? '') ?: null,
            (int) ($_POST['experience'] ?? 0),
            (float) ($_POST['fee'] ?? 0),
            trim($_POST['bio'] ?? '') ?: null,
            $doctorId,
        ]);
        $pdo->commit();
        $_SESSION['user']['name'] = trim($_POST['name'] ?? '');
        set_flash('success', 'Profile updated.');
    }
    redirect('doctor/profile.php');
}
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container"><div class="row justify-content-center"><div class="col-lg-8">
    <h1 class="fw-bold mb-4">Doctor profile</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <form method="post" class="card p-4"><?= csrf_field() ?><div class="row g-3">
        <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($profile['name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($profile['phone']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Department</label><input class="form-control" value="<?= e($profile['department_name']) ?>" disabled></div>
        <div class="col-md-6"><label class="form-label">Specialization</label><input class="form-control" name="specialization" value="<?= e($profile['specialization']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e($profile['qualification']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Experience (years)</label><input class="form-control" type="number" min="0" name="experience" value="<?= (int) $profile['experience_years'] ?>"></div>
        <div class="col-md-6"><label class="form-label">Consultation fee</label><input class="form-control" type="number" min="0" step="0.01" name="fee" value="<?= e($profile['consultation_fee']) ?>"></div>
        <div class="col-12"><label class="form-label">Bio</label><textarea class="form-control" name="bio" rows="4"><?= e($profile['bio']) ?></textarea></div>
        <div class="col-12"><button class="btn btn-primary">Update profile</button></div>
    </div></form>
</div></div></div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
