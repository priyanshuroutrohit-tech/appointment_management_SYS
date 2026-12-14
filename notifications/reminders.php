<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/notification.php';

$appointments = $pdo->query(
    "SELECT a.id,a.patient_id,a.appointment_date,a.appointment_time,u.name AS patient_name,u.email,u.phone,du.name AS doctor_name
     FROM appointments a
     JOIN users u ON u.id=a.patient_id
     JOIN users du ON du.id=a.doctor_id
     WHERE a.appointment_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
     AND a.status IN ('pending','approved')"
)->fetchAll();

foreach ($appointments as $appointment) {
    $subject = 'MediBook appointment reminder';
    $message = "Hello {$appointment['patient_name']},\n\n"
        . "This is a reminder for your appointment with {$appointment['doctor_name']} "
        . "on {$appointment['appointment_date']} at {$appointment['appointment_time']}.\n\n"
        . "MediBook";

    $date = $appointment['appointment_date'];
    $time = $appointment['appointment_time'];
    $emailKey = 'reminder:' . $appointment['id'] . ':' . $date . ':' . $time . ':email';
    $smsKey = 'reminder:' . $appointment['id'] . ':' . $date . ':' . $time . ':sms';

    send_notification(
        $pdo,
        (int) $appointment['patient_id'],
        'email',
        'reminder',
        $subject,
        $message,
        $emailKey,
        (int) $appointment['id']
    );
    send_notification(
        $pdo,
        (int) $appointment['patient_id'],
        'sms',
        'reminder',
        '',
        $message,
        $smsKey,
        (int) $appointment['id']
    );
}

echo 'Processed ' . count($appointments) . " appointment reminder(s).\n";
