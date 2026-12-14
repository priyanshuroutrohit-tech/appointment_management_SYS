<?php
$pageTitle='Manage Schedules';
require_once __DIR__.'/../includes/header.php';
require_role('admin');

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf()) set_flash('danger','Invalid security token.');
    else{
        $doctor=filter_input(INPUT_POST,'doctor',FILTER_VALIDATE_INT);
        $action=$_POST['action']??'';
        if($doctor && $action==='save_schedule'){
            $day=$_POST['day']??'';
            $validDays=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            $duration=filter_input(INPUT_POST,'duration',FILTER_VALIDATE_INT);
            if(in_array($day,$validDays,true) && preg_match('/^\d{2}:\d{2}$/',$_POST['start']??'') && preg_match('/^\d{2}:\d{2}$/',$_POST['end']??'') && $duration>=10 && $_POST['end']>$_POST['start']){
                $pdo->prepare("INSERT INTO doctor_schedules (doctor_id,day_of_week,start_time,end_time,slot_duration,break_start,break_end) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE start_time=VALUES(start_time),end_time=VALUES(end_time),slot_duration=VALUES(slot_duration),break_start=VALUES(break_start),break_end=VALUES(break_end)")
                    ->execute([$doctor,$day,$_POST['start'],$_POST['end'],$duration,$_POST['break_start']?:null,$_POST['break_end']?:null]);
                set_flash('success','Schedule saved.');
            }else set_flash('danger','Please enter a valid schedule.');
        }elseif($doctor && $action==='add_leave'){
            $date=$_POST['leave_date']??'';
            if(is_valid_date($date) && $date>=date('Y-m-d')){
                $pdo->prepare('INSERT INTO doctor_leaves (doctor_id,leave_date,reason) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE reason=VALUES(reason)')
                    ->execute([$doctor,$date,trim($_POST['reason']??'')?:null]);
                set_flash('success','Unavailable date added.');
            }else set_flash('danger','Please enter a valid future date.');
        }elseif($doctor && $action==='delete_leave'){
            $leaveId=filter_input(INPUT_POST,'leave_id',FILTER_VALIDATE_INT);
            $pdo->prepare('DELETE FROM doctor_leaves WHERE id=? AND doctor_id=?')->execute([$leaveId,$doctor]);
            set_flash('success','Unavailable date removed.');
        }
    }
    redirect('admin/schedules.php?doctor=' . (filter_input(INPUT_POST,'doctor',FILTER_VALIDATE_INT) ?: ''));
}
$doctors=$pdo->query("SELECT d.user_id,u.name FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.status='active' ORDER BY u.name")->fetchAll();
$selected=filter_input(INPUT_GET,'doctor',FILTER_VALIDATE_INT);
$scheduleRows=[];
$leaveRows=[];
if($selected){
    $statement=$pdo->prepare('SELECT * FROM doctor_schedules WHERE doctor_id=? ORDER BY FIELD(day_of_week,"Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")');
    $statement->execute([$selected]);$scheduleRows=$statement->fetchAll();
    $statement=$pdo->prepare('SELECT * FROM doctor_leaves WHERE doctor_id=? AND leave_date>=CURDATE() ORDER BY leave_date');
    $statement->execute([$selected]);$leaveRows=$statement->fetchAll();
}
$flash=flash();
?>
<section class="dashboard-section py-5"><div class="container"><h1 class="fw-bold mb-4">Manage doctor schedules</h1><?php if($flash):?><div class="alert alert-<?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;?>
<form method="get" class="card p-4 mb-4"><div class="row g-3"><div class="col-md-10"><select class="form-select" name="doctor" required><option value="">Choose doctor</option><?php foreach($doctors as $doctor):?><option value="<?= (int)$doctor['user_id']?>" <?=$selected===(int)$doctor['user_id']?'selected':''?>><?=e($doctor['name'])?></option><?php endforeach;?></select></div><div class="col-md-2"><button class="btn btn-primary w-100">Load</button></div></div></form>
<?php if($selected):?><div class="row g-4">
<div class="col-lg-6"><div class="card"><div class="card-body p-4"><h4>Set working hours</h4><form method="post" class="row g-3"><?=csrf_field()?> <input type="hidden" name="action" value="save_schedule"><input type="hidden" name="doctor" value="<?= (int)$selected?>"><div class="col-12"><select class="form-select" name="day" required><?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day):?><option><?=$day?></option><?php endforeach;?></select></div><div class="col-6"><input class="form-control" type="time" name="start" required></div><div class="col-6"><input class="form-control" type="time" name="end" required></div><div class="col-4"><input class="form-control" type="number" name="duration" value="30" min="10" required></div><div class="col-4"><input class="form-control" type="time" name="break_start"></div><div class="col-4"><input class="form-control" type="time" name="break_end"></div><div class="col-12"><button class="btn btn-primary">Save schedule</button></div></form></div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-body p-4"><h4>Current schedules</h4><?php foreach($scheduleRows as $schedule):?><div class="appointment-row"><div><strong><?=e($schedule['day_of_week'])?></strong><div class="small text-secondary"><?=format_time($schedule['start_time'])?> - <?=format_time($schedule['end_time'])?></div></div><span class="badge bg-primary"><?= (int)$schedule['slot_duration']?> min</span></div><?php endforeach;?><?php if(!$scheduleRows):?><div class="alert alert-info">No schedules configured.</div><?php endif;?></div></div></div>
<div class="col-lg-12"><div class="card"><div class="card-body p-4"><h4>Unavailable dates</h4><form method="post" class="row g-3 mb-4"><?=csrf_field()?> <input type="hidden" name="action" value="add_leave"><input type="hidden" name="doctor" value="<?= (int)$selected?>"><div class="col-md-5"><input class="form-control" type="date" name="leave_date" min="<?=date('Y-m-d')?>" required></div><div class="col-md-5"><input class="form-control" name="reason" placeholder="Reason"></div><div class="col-md-2"><button class="btn btn-primary w-100">Add</button></div></form><?php foreach($leaveRows as $leave):?><div class="appointment-row"><div><strong><?=format_date($leave['leave_date'])?></strong><div class="small text-secondary"><?=e($leave['reason'])?></div></div><form method="post"><?=csrf_field()?> <input type="hidden" name="action" value="delete_leave"><input type="hidden" name="doctor" value="<?= (int)$selected?>"><input type="hidden" name="leave_id" value="<?= (int)$leave['id']?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></div><?php endforeach;?></div></div></div>
</div><?php endif;?>
</div></section><?php require_once __DIR__.'/../includes/footer.php'; ?>
