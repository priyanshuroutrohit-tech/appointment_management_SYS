<?php
$pageTitle = 'Contact';
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Invalid security token. Please try again.');
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($message) < 10) {
            set_flash('danger', 'Please enter your name, a valid email and a message of at least 10 characters.');
        } else {
            set_flash('success', 'Thank you. Your message has been recorded for this demonstration.');
        }
    }
    redirect('contact.php');
}
$flash = flash();
?>
<section class="page-header py-5"><div class="container"><h1 class="fw-bold">Contact us</h1></div></section>
<section class="py-5"><div class="container"><div class="row g-5">
    <div class="col-lg-5"><h3>We are here to help</h3><p class="text-secondary">Send a message about appointments, accounts or general information.</p><p><i class="bi bi-envelope text-primary me-2"></i>contact@medibook.local</p><p><i class="bi bi-telephone text-primary me-2"></i>+91 98765 43210</p></div>
    <div class="col-lg-7">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <form method="post" class="card p-4">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
            <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
            <div class="mb-3"><label class="form-label">Message</label><textarea class="form-control" name="message" rows="5" minlength="10" required></textarea></div>
            <button class="btn btn-primary">Send message</button>
        </form>
    </div>
</div></div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
