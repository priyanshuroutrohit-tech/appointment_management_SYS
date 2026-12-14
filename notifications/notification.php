<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/notifications.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/sms.php';

function send_notification(
    PDO $pdo,
    int $userId,
    string $channel,
    string $type,
    string $subject,
    string $message,
    string $deliveryKey,
    ?int $appointmentId = null,
    ?string $recipientOverride = null
): array {
    if (!in_array($channel, ['email', 'sms'], true)) {
        return ['success' => false, 'error' => 'Invalid notification channel.'];
    }

    $existing = $pdo->prepare('SELECT id,status FROM notifications WHERE delivery_key=?');
    $existing->execute([$deliveryKey]);
    $existingRow = $existing->fetch();
    if ($existingRow && in_array($existingRow['status'], ['sent', 'dry_run'], true)) {
        return ['success' => true, 'duplicate' => true, 'error' => ''];
    }

    $user = $pdo->prepare('SELECT name,email,phone FROM users WHERE id=?');
    $user->execute([$userId]);
    $userRow = $user->fetch();
    if (!$userRow) {
        return ['success' => false, 'error' => 'Notification recipient does not exist.'];
    }

    $recipient = $recipientOverride ?: ($channel === 'email' ? $userRow['email'] : $userRow['phone']);
    if ($recipient === null || trim((string) $recipient) === '') {
        return ['success' => false, 'error' => 'The recipient has no ' . ($channel === 'email' ? 'email address' : 'phone number') . '.'];
    }

    if (NOTIFICATIONS_DRY_RUN) {
        $result = ['success' => true, 'error' => '', 'dry_run' => true];
    } elseif ($channel === 'email') {
        $result = send_smtp_email($recipient, $subject, $message);
    } else {
        $result = send_custom_sms($recipient, $message);
    }

    $status = NOTIFICATIONS_DRY_RUN ? 'dry_run' : ($result['success'] ? 'sent' : 'failed');
    $errorMessage = $result['error'] ?: null;
    $sentAt = $result['success'] ? date('Y-m-d H:i:s') : null;

    if ($existingRow) {
        $pdo->prepare(
            "UPDATE notifications SET channel=?,type=?,message=?,status=?,error_message=?,appointment_id=?,sent_at=?,is_read=0
             WHERE id=?"
        )->execute([$channel, $type, $message, $status, $errorMessage, $appointmentId, $sentAt, $existingRow['id']]);
    } else {
        $pdo->prepare(
            "INSERT INTO notifications
             (user_id,appointment_id,channel,type,message,delivery_key,status,error_message,sent_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $userId,
            $appointmentId,
            $channel,
            $type,
            $message,
            $deliveryKey,
            $status,
            $errorMessage,
            $sentAt,
        ]);
    }

    return [
        'success' => $result['success'],
        'error' => $result['error'],
        'dry_run' => NOTIFICATIONS_DRY_RUN,
    ];
}
