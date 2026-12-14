<?php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../notifications/notification.php';

if (!is_logged_in() || current_user()['role'] !== 'patient') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$doctorId = filter_input(INPUT_POST, 'doctor', FILTER_VALIDATE_INT);
$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if (!$doctorId || !is_valid_date($date) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time) || strlen($reason) < 5) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please provide a valid doctor, date, time and reason.']);
    exit;
}

if (!is_slot_available($pdo, $doctorId, $date, $time)) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'This slot is no longer available. Please choose another.']);
    exit;
}

try {
    $statement = $pdo->prepare(
        "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status)
         VALUES (?, ?, ?, ?, ?, 'pending')"
    );
    $statement->execute([current_user()['id'], $doctorId, $date, $time, $reason]);
    $appointmentId = (int) $pdo->lastInsertId();
    $doctor = $pdo->prepare('SELECT u.name FROM users u JOIN doctors d ON d.user_id=u.id WHERE d.user_id=?');
    $doctor->execute([$doctorId]);
    $doctorName = (string) $doctor->fetchColumn();
    $message = "MediBook: Your appointment with {$doctorName} is booked for "
        . format_date($date) . ' at ' . format_time($time) . '. Status: pending approval.';
    $key = 'booking:' . $appointmentId . ':';
    send_notification($pdo, current_user()['id'], 'email', 'booking', 'MediBook appointment confirmation', $message, $key . 'email', $appointmentId);
    send_notification($pdo, current_user()['id'], 'sms', 'booking', '', $message, $key . 'sms', $appointmentId);
    echo json_encode(['success' => true, 'message' => 'Appointment booked successfully.', 'appointment_id' => $appointmentId]);
} catch (PDOException $exception) {
    error_log('MediBook booking error: ' . $exception->getMessage());
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'The appointment could not be booked. The slot may already be reserved.']);
}
