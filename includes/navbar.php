<?php
$user = current_user();
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold text-primary" href="<?= e(url('index.php')) ?>">
            <i class="bi bi-heart-pulse-fill me-2"></i>MediBook
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-lg-center">
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('doctors.php')) ?>">Doctors</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('departments.php')) ?>">Departments</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('about.php')) ?>">About</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('contact.php')) ?>">Contact</a></li>
                <?php if ($user): ?>
                    <li class="nav-item dropdown ms-lg-3">
                        <a class="nav-link dropdown-toggle btn btn-outline-primary px-3" href="#" data-bs-toggle="dropdown">
                            <?= e($user['name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= e(url($user['role'] . '/dashboard.php')) ?>">Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-lg-3"><a class="btn btn-outline-primary me-2" href="<?= e(url('login.php')) ?>">Login</a></li>
                    <li class="nav-item"><a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
