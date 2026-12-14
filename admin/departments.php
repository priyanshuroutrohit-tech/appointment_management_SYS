<?php
$pageTitle = 'Manage Departments';
require_once __DIR__ . '/../includes/header.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) set_flash('danger', 'Invalid security token.');
    else {
        $action = $_POST['action'] ?? '';
        $id = filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT);
        if ($action === 'delete' && $id) {
            try { $pdo->prepare('DELETE FROM departments WHERE id=?')->execute([$id]); set_flash('success', 'Department deleted.'); }
            catch (PDOException) { set_flash('danger', 'Department cannot be deleted while doctors are assigned.'); }
        } elseif ($action === 'save') {
            $name = trim($_POST['name'] ?? '');
            $specialization = trim($_POST['specialization'] ?? '');
            if ($name === '' || $specialization === '') set_flash('danger', 'Name and specialization are required.');
            else {
                try {
                    if ($id) $pdo->prepare('UPDATE departments SET name=?, specialization=?, description=?, status=? WHERE id=?')->execute([$name,$specialization,trim($_POST['description'] ?? '') ?: null,$_POST['status'] ?? 'active',$id]);
                    else $pdo->prepare('INSERT INTO departments (name,specialization,description) VALUES (?, ?, ?)')->execute([$name,$specialization,trim($_POST['description'] ?? '') ?: null]);
                    set_flash('success', 'Department saved.');
                } catch (PDOException) { set_flash('danger', 'Department name already exists.'); }
            }
        }
    }
    redirect('admin/departments.php');
}
$departments = $pdo->query("SELECT d.*, COUNT(doc.user_id) AS doctor_count FROM departments d LEFT JOIN doctors doc ON doc.department_id=d.id GROUP BY d.id ORDER BY d.name")->fetchAll();
$editId = filter_input(INPUT_GET,'edit',FILTER_VALIDATE_INT);
$edit = null;
if ($editId) { $statement=$pdo->prepare('SELECT * FROM departments WHERE id=?');$statement->execute([$editId]);$edit=$statement->fetch(); }
$flash=flash();
?>
<section class="dashboard-section py-5"><div class="container"><h1 class="fw-bold mb-4">Manage departments</h1><?php if($flash):?><div class="alert alert-<?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;?>
<div class="row g-4"><div class="col-lg-5"><div class="card"><div class="card-body p-4"><h4><?= $edit?'Edit department':'Add department' ?></h4><form method="post" class="row g-3"><?=csrf_field()?> <input type="hidden" name="action" value="save"><input type="hidden" name="department_id" value="<?=$edit?(int)$edit['id']:''?>"><div class="col-12"><input class="form-control" name="name" placeholder="Department name" value="<?=e($edit['name']??'')?>" required></div><div class="col-12"><input class="form-control" name="specialization" placeholder="Specialization" value="<?=e($edit['specialization']??'')?>" required></div><div class="col-12"><textarea class="form-control" name="description" rows="3" placeholder="Description"><?=e($edit['description']??'')?></textarea></div><?php if($edit):?><div class="col-12"><select class="form-select" name="status"><option value="active">Active</option><option value="inactive" <?=($edit['status']??'')==='inactive'?'selected':''?>>Inactive</option></select></div><?php endif;?><div class="col-12"><button class="btn btn-primary">Save</button></div></form></div></div></div>
<div class="col-lg-7"><div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Name</th><th>Doctors</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($departments as $department):?><tr><td><?=e($department['name'])?></td><td><?= (int)$department['doctor_count']?></td><td><?=status_badge($department['status'])?></td><td><a class="btn btn-sm btn-outline-primary" href="<?=e(url('admin/departments.php?edit='.$department['id']))?>">Edit</a><form method="post" class="d-inline"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="department_id" value="<?= (int)$department['id']?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr><?php endforeach;?></tbody></table></div></div></div></div>
</div></section><?php require_once __DIR__.'/../includes/footer.php'; ?>
