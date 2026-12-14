<?php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in() || !in_array(current_user()['role'], ['patient', 'admin'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in.']);
    exit;
}

$doctorId = filter_input(INPUT_GET, 'doctor', FILTER_VALIDATE_INT);
$date = $_GET['date'] ?? '';
if (!$doctorId || !is_valid_date($date) || $date < date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Please select a valid doctor and future date.']);
    exit;
}

$day = date('l', strtotime($date));
$schedule = $pdo->prepare('SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?');
$schedule->execute([$doctorId, $day]);
$scheduleRow = $schedule->fetch();

if (!$scheduleRow) {
    echo json_encode(['success' => true, 'slots' => [], 'message' => 'The doctor does not work on this day.']);
    exit;
}

$leave = $pdo->prepare('SELECT id FROM doctor_leaves WHERE doctor_id = ? AND leave_date = ?');
$leave->execute([$doctorId, $date]);
if ($leave->fetch()) {
    echo json_encode(['success' => true, 'slots' => [], 'message' => 'The doctor is unavailable on this date.']);
    exit;
}

$slots = generate_slots(
    $scheduleRow['start_time'],
    $scheduleRow['end_time'],
    (int) $scheduleRow['slot_duration'],
    $scheduleRow['break_start'],
    $scheduleRow['break_end']
);

$booked = $pdo->prepare(
    "SELECT appointment_time FROM appointments
     WHERE doctor_id = ? AND appointment_date = ?
     AND status NOT IN ('cancelled','rejected')"
);
$booked->execute([$doctorId, $date]);
$bookedTimes = array_column($booked->fetchAll(), 'appointment_time');
$available = array_values(array_filter($slots, fn(string $slot): bool => !in_array($slot, $bookedTimes, true)));

echo json_encode(['success' => true, 'slots' => $available]);
