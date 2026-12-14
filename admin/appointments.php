<?php
$pageTitle='Manage Appointments';
require_once __DIR__.'/../includes/header.php';
require_role('admin');
require_once __DIR__.'/../notifications/notification.php';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf()) set_flash('danger','Invalid security token.');
    else{
        $action=$_POST['action']??'';
        if($action==='create'){
            $patientId=filter_input(INPUT_POST,'patient_id',FILTER_VALIDATE_INT);
            $doctorId=filter_input(INPUT_POST,'doctor_id',FILTER_VALIDATE_INT);
            $date=trim($_POST['appointment_date']??'');
            $time=trim($_POST['appointment_time']??'');
            $reason=trim($_POST['reason']??'');
            $status=$_POST['status']??'approved';

            if(!$patientId || !$doctorId || !is_valid_date($date) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/',$time) || strlen($reason)<5 || !in_array($status,['pending','approved'],true)){
                set_flash('danger','Please complete all appointment fields with valid values.');
            }elseif(!is_slot_available($pdo,$doctorId,$date,$time)){
                set_flash('danger','No slot is available for the selected doctor, date and time.');
            }else{
                try{
                    $pdo->prepare("INSERT INTO appointments (patient_id,doctor_id,appointment_date,appointment_time,reason,status) VALUES (?, ?, ?, ?, ?, ?)")
                        ->execute([$patientId,$doctorId,$date,$time,$reason,$status]);
                    $appointmentId=(int)$pdo->lastInsertId();
                    $doctor=$pdo->prepare('SELECT u.name FROM users u JOIN doctors d ON d.user_id=u.id WHERE d.user_id=?');
                    $doctor->execute([$doctorId]);
                    $doctorName=(string)$doctor->fetchColumn();
                    $message="MediBook: Your appointment with {$doctorName} is booked for "
                        .format_date($date).' at '.format_time($time).'. Status: '.$status.'.';
                    $key='booking:'.$appointmentId.':';
                    send_notification($pdo,$patientId,'email','booking','MediBook appointment confirmation',$message,$key.'email',$appointmentId);
                    send_notification($pdo,$patientId,'sms','booking','',$message,$key.'sms',$appointmentId);
                    set_flash('success','Appointment added successfully.');
                }catch(PDOException $exception){
                    error_log('MediBook admin appointment error: '.$exception->getMessage());
                    set_flash('danger','The appointment could not be added. The slot may already be reserved.');
                }
            }
        }else{
            $id=filter_input(INPUT_POST,'appointment_id',FILTER_VALIDATE_INT);
            $status=$_POST['status']??'';
            if($id && in_array($status,['pending','approved','rejected','cancelled','completed'],true)){
                $pdo->prepare('UPDATE appointments SET status=? WHERE id=?')->execute([$status,$id]);
                set_flash('success','Appointment status updated.');
            }
        }
    }
    redirect('admin/appointments.php');
}
$appointments=$pdo->query("SELECT a.*, pu.name AS patient_name, du.name AS doctor_name FROM appointments a JOIN users pu ON pu.id=a.patient_id JOIN users du ON du.id=a.doctor_id ORDER BY a.appointment_date DESC,a.appointment_time DESC")->fetchAll();
$patients=$pdo->query("SELECT u.id,u.name,u.email FROM users u JOIN patients p ON p.user_id=u.id WHERE u.role='patient' AND u.status='active' ORDER BY u.name")->fetchAll();
$doctors=$pdo->query("SELECT d.user_id,u.name,d.specialization FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.status='active' AND u.status='active' ORDER BY u.name")->fetchAll();
$flash=flash();
?>
<section class="dashboard-section py-5"><div class="container"><h1 class="fw-bold mb-4">Manage appointments</h1><?php if($flash):?><div class="alert alert-<?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;?>
<div class="card mb-4"><div class="card-body p-4"><h4 class="mb-4">Add appointment</h4>
<form method="post" id="admin-booking-form" class="row g-3">
<?=csrf_field()?> <input type="hidden" name="action" value="create">
<div class="col-md-6"><label class="form-label">Patient</label><select class="form-select" name="patient_id" required><option value="">Choose patient</option><?php foreach($patients as $patient):?><option value="<?= (int)$patient['id']?>"><?=e($patient['name'])?> (<?=e($patient['email'])?>)</option><?php endforeach;?></select></div>
<div class="col-md-6"><label class="form-label">Doctor</label><select class="form-select" id="admin-doctor" name="doctor_id" required><option value="">Choose doctor</option><?php foreach($doctors as $doctor):?><option value="<?= (int)$doctor['user_id']?>"><?=e($doctor['name'])?> - <?=e($doctor['specialization'])?></option><?php endforeach;?></select></div>
<div class="col-md-4"><label class="form-label">Date</label><input class="form-control" type="date" id="admin-date" name="appointment_date" min="<?=date('Y-m-d')?>" required></div>
<div class="col-md-4"><label class="form-label">Available time slot</label><select class="form-select" id="admin-time" name="appointment_time" required><option value="">Choose doctor and date</option></select></div>
<div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status"><option value="approved">Approved</option><option value="pending">Pending</option></select></div>
<div class="col-12"><label class="form-label">Reason</label><textarea class="form-control" name="reason" rows="3" minlength="5" required></textarea></div>
<div class="col-12"><button class="btn btn-primary">Add appointment</button></div>
</form><div id="admin-slot-message" class="mt-3"></div>
</div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Patient</th><th>Doctor</th><th>Date & time</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($appointments as $appointment):?><tr><td><?=e($appointment['patient_name'])?></td><td><?=e($appointment['doctor_name'])?></td><td><?=format_date($appointment['appointment_date'])?> · <?=format_time($appointment['appointment_time'])?></td><td><?=status_badge($appointment['status'])?></td><td><form method="post" class="d-flex gap-2"><?=csrf_field()?><input type="hidden" name="appointment_id" value="<?= (int)$appointment['id']?>"><select class="form-select form-select-sm" name="status"><?php foreach(['pending','approved','rejected','cancelled','completed'] as $status):?><option value="<?=$status?>" <?=$appointment['status']===$status?'selected':''?>><?=ucfirst($status)?></option><?php endforeach;?></select><button class="btn btn-sm btn-primary">Update</button></form></td></tr><?php endforeach;?>
</tbody></table></div></div></div></section>
<script>window.ADMIN_APPOINTMENT_CONFIG={baseUrl:<?=json_encode(url('ajax'))?>};</script>
<script src="<?=e(url('assets/js/admin-appointments.js'))?>"></script>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
