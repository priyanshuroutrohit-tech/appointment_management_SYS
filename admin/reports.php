<?php
$pageTitle='Appointment Reports';
require_once __DIR__.'/../includes/header.php';
require_role('admin');

$statusRows=$pdo->query("SELECT status,COUNT(*) AS total FROM appointments GROUP BY status")->fetchAll();
$departmentRows=$pdo->query("SELECT dep.name,COUNT(a.id) AS total FROM departments dep LEFT JOIN doctors d ON d.department_id=dep.id LEFT JOIN appointments a ON a.doctor_id=d.user_id GROUP BY dep.id ORDER BY total DESC")->fetchAll();
$monthlyRows=$pdo->query("SELECT DATE_FORMAT(appointment_date,'%Y-%m') AS month,COUNT(*) AS total FROM appointments GROUP BY month ORDER BY month DESC LIMIT 12")->fetchAll();
?>
<section class="dashboard-section py-5"><div class="container"><h1 class="fw-bold mb-4">Appointment reports</h1><div class="row g-4">
<div class="col-lg-4"><div class="card"><div class="card-body p-4"><h4>By status</h4><?php foreach($statusRows as $row):?><div class="appointment-row"><span><?=ucfirst($row['status'])?></span><strong><?= (int)$row['total']?></strong></div><?php endforeach;?></div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-body p-4"><h4>By department</h4><?php foreach($departmentRows as $row):?><div class="appointment-row"><span><?=e($row['name'])?></span><strong><?= (int)$row['total']?></strong></div><?php endforeach;?></div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-body p-4"><h4>Monthly bookings</h4><?php foreach($monthlyRows as $row):?><div class="appointment-row"><span><?=e($row['month'])?></span><strong><?= (int)$row['total']?></strong></div><?php endforeach;?></div></div></div>
</div></div></section><?php require_once __DIR__.'/../includes/footer.php'; ?>
