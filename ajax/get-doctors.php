<?php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in() || !in_array(current_user()['role'], ['patient', 'admin'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in.']);
    exit;
}

$departmentId = filter_input(INPUT_GET, 'department', FILTER_VALIDATE_INT);
if (!$departmentId) {
    echo json_encode(['success' => true, 'doctors' => []]);
    exit;
}

$statement = $pdo->prepare(
    "SELECT d.user_id, u.name, d.specialization, d.qualification, d.consultation_fee
     FROM doctors d
     JOIN users u ON u.id = d.user_id
     WHERE d.department_id = ? AND d.status = 'active' AND u.status = 'active'
     ORDER BY u.name"
);
$statement->execute([$departmentId]);
echo json_encode(['success' => true, 'doctors' => $statement->fetchAll()]);
