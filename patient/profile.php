<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
require_role('patient');
$userId = current_user()['id'];
$statement = $pdo->prepare("SELECT u.*, p.* FROM users u JOIN patients p ON p.user_id = u.id WHERE u.id = ?");
$statement->execute([$userId]);
$profile = $statement->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token.');
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET name=?, phone=? WHERE id=?')->execute([trim($_POST['name'] ?? ''), trim($_POST['phone'] ?? '') ?: null, $userId]);
        $pdo->prepare('UPDATE patients SET date_of_birth=?, gender=?, address=?, blood_group=?, emergency_contact=? WHERE user_id=?')->execute([
            $_POST['date_of_birth'] ?: null,
            $_POST['gender'] ?: null,
            trim($_POST['address'] ?? '') ?: null,
            trim($_POST['blood_group'] ?? '') ?: null,
            trim($_POST['emergency_contact'] ?? '') ?: null,
            $userId,
        ]);
        $pdo->commit();
        $_SESSION['user']['name'] = trim($_POST['name'] ?? '');
        set_flash('success', 'Profile updated.');
    }
    redirect('patient/profile.php');
}
$flash = flash();
?>
<section class="dashboard-section py-5"><div class="container"><div class="row justify-content-center"><div class="col-lg-8">
    <h1 class="fw-bold mb-4">My profile</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <form method="post" class="card p-4">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($profile['name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($profile['phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Date of birth</label><input class="form-control" type="date" name="date_of_birth" value="<?= e($profile['date_of_birth']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Gender</label><select class="form-select" name="gender"><option value="">Choose</option><?php foreach (['male','female','other'] as $gender): ?><option value="<?= $gender ?>" <?= $profile['gender'] === $gender ? 'selected' : '' ?>><?= ucfirst($gender) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Blood group</label><input class="form-control" name="blood_group" value="<?= e($profile['blood_group']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Emergency contact</label><input class="form-control" name="emergency_contact" value="<?= e($profile['emergency_contact']) ?>"></div>
            <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="3"><?= e($profile['address']) ?></textarea></div>
            <div class="col-12"><button class="btn btn-primary">Update profile</button></div>
        </div>
    </form>
</div></div></div></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
