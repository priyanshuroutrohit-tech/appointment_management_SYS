<?php
$pageTitle='Notifications';
require_once __DIR__.'/../includes/header.php';
require_role('admin');
require_once __DIR__.'/../notifications/notification.php';

if($_SERVER['REQUEST_METHOD']==='POST' && verify_csrf()){
    $action=$_POST['action']??'';
    if($action==='test_email' || $action==='test_sms'){
        $channel=$action==='test_email'?'email':'sms';
        $recipient=trim($_POST['recipient']??'');
        $message='MediBook test '.$channel.' notification.';
        $subject='MediBook notification test';
        $key='test:'.current_user()['id'].':'.$channel.':'.time();
        $result=send_notification(
            $pdo,
            current_user()['id'],
            $channel,
            'test',
            $subject,
            $message,
            $key,
            null,
            $recipient
        );
        if($result['success']){
            set_flash('success',$result['dry_run']?'Test notification recorded in dry-run mode.':'Test notification sent successfully.');
        }else{
            set_flash('danger','Test notification failed: '.$result['error']);
        }
    }else{
        $id=filter_input(INPUT_POST,'notification_id',FILTER_VALIDATE_INT);
        if($id){$pdo->prepare('DELETE FROM notifications WHERE id=?')->execute([$id]);set_flash('success','Notification deleted.');}
    }
    redirect('admin/notifications.php');
}
$notifications=$pdo->query("SELECT n.*,u.name FROM notifications n JOIN users u ON u.id=n.user_id ORDER BY n.created_at DESC")->fetchAll();
$flash=flash();
?>
<section class="dashboard-section py-5"><div class="container"><h1 class="fw-bold mb-4">Notification records</h1><?php if($flash):?><div class="alert alert-<?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;?>
<div class="card mb-4"><div class="card-body p-4"><h4>Test delivery</h4><p class="text-secondary">Send a test email or SMS. Real delivery requires credentials in <code>config/notifications.php</code>.</p>
<form method="post" class="row g-3"><?=csrf_field()?><div class="col-md-8"><label class="form-label">Recipient email or phone</label><input class="form-control" name="recipient" required></div><div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary" name="action" value="test_email">Test email</button><button class="btn btn-outline-primary" name="action" value="test_sms">Test SMS</button></div></form>
</div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>User</th><th>Channel</th><th>Type</th><th>Message</th><th>Status</th><th>Error</th><th>Action</th></tr></thead><tbody><?php foreach($notifications as $notification):?><tr><td><?=e($notification['name'])?></td><td><?=ucfirst($notification['channel'])?></td><td><?=e($notification['type'])?></td><td><?=e($notification['message'])?></td><td><?=status_badge($notification['status'])?></td><td><?=e($notification['error_message'])?></td><td><form method="post"><?=csrf_field()?><input type="hidden" name="notification_id" value="<?= (int)$notification['id']?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr><?php endforeach;?><?php if(!$notifications):?><tr><td colspan="7" class="text-center text-secondary py-4">No notifications yet.</td></tr><?php endif;?></tbody></table></div></div>
</div></section><?php require_once __DIR__.'/../includes/footer.php'; ?>
