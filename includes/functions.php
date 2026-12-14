<?php

declare(strict_types=1);

const APP_URL = '/appoetment';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function format_date(?string $date): string
{
    return $date ? date('d M Y', strtotime($date)) : '-';
}

function format_time(?string $time): string
{
    return $time ? date('h:i A', strtotime($time)) : '-';
}

function status_badge(string $status): string
{
    $classes = [
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'cancelled' => 'secondary',
        'completed' => 'primary',
        'active' => 'success',
        'inactive' => 'secondary',
        'sent' => 'success',
        'failed' => 'danger',
        'dry_run' => 'warning',
    ];

    return '<span class="badge bg-' . ($classes[$status] ?? 'secondary') . '">' . e(ucfirst($status)) . '</span>';
}

function generate_slots(string $start, string $end, int $duration, ?string $breakStart = null, ?string $breakEnd = null): array
{
    $slots = [];
    $current = strtotime($start);
    $finish = strtotime($end);
    $breakStartTime = $breakStart ? strtotime($breakStart) : null;
    $breakEndTime = $breakEnd ? strtotime($breakEnd) : null;

    while ($current + ($duration * 60) <= $finish) {
        $slotEnd = $current + ($duration * 60);
        $isBreak = $breakStartTime !== null
            && $breakEndTime !== null
            && $current < $breakEndTime
            && $slotEnd > $breakStartTime;

        if (!$isBreak) {
            $slots[] = date('H:i:s', $current);
        }

        $current = $slotEnd;
    }

    return $slots;
}

function is_valid_date(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function appointment_status(string $status): string
{
    return match ($status) {
        'pending' => 'Pending approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
        default => ucfirst($status),
    };
}

function is_slot_available(PDO $pdo, int $doctorId, string $date, string $time): bool
{
    if (!is_valid_date($date) || $date < date('Y-m-d')) {
        return false;
    }

    $day = date('l', strtotime($date));
    $schedule = $pdo->prepare(
        'SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?'
    );
    $schedule->execute([$doctorId, $day]);
    $scheduleRow = $schedule->fetch();

    if (!$scheduleRow) {
        return false;
    }

    $leave = $pdo->prepare('SELECT id FROM doctor_leaves WHERE doctor_id = ? AND leave_date = ?');
    $leave->execute([$doctorId, $date]);
    if ($leave->fetch()) {
        return false;
    }

    $slots = generate_slots(
        $scheduleRow['start_time'],
        $scheduleRow['end_time'],
        (int) $scheduleRow['slot_duration'],
        $scheduleRow['break_start'],
        $scheduleRow['break_end']
    );
    if (!in_array($time, $slots, true)) {
        return false;
    }

    $booking = $pdo->prepare(
        "SELECT id FROM appointments
         WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
         AND status NOT IN ('cancelled','rejected')"
    );
    $booking->execute([$doctorId, $date, $time]);

    return !$booking->fetch();
}
