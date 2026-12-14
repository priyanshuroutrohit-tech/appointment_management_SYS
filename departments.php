<?php
$pageTitle = 'Departments';
require_once __DIR__ . '/includes/header.php';
$departments = $pdo->query("SELECT d.*, COUNT(doc.user_id) AS doctor_count FROM departments d LEFT JOIN doctors doc ON doc.department_id = d.id AND doc.status = 'active' WHERE d.status = 'active' GROUP BY d.id ORDER BY d.name")->fetchAll();
?>
<section class="page-header py-5"><div class="container"><h1 class="fw-bold">Hospital departments</h1></div></section>
<section class="py-5"><div class="container"><div class="row g-4">
<?php foreach ($departments as $department): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body p-4">
                <div class="icon-box mb-3"><i class="bi bi-hospital"></i></div>
                <h4><?= e($department['name']) ?></h4>
                <p class="text-primary"><?= e($department['specialization']) ?></p>
                <p class="text-secondary"><?= e($department['description']) ?></p>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small text-secondary"><?= (int) $department['doctor_count'] ?> doctors</span>
                    <a class="btn btn-outline-primary" href="<?= e(url('doctors.php?department=' . $department['id'])) ?>">View doctors</a>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div></div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
