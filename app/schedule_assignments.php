<?php

function employee_schedule_schema_sql(): string
{
    return "CREATE TABLE IF NOT EXISTS employee_schedule_assignments (
        employee_id INT NOT NULL,
        effective_from DATE NOT NULL,
        schedule_snapshot MEDIUMTEXT NOT NULL,
        cycle_start DATE NULL,
        reason VARCHAR(255) NOT NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (employee_id, effective_from),
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
}

function schedule_snapshot(PDO $pdo, int $scheduleId): array
{
    $query = $pdo->prepare('SELECT * FROM work_schedules WHERE id = ?');
    $query->execute([$scheduleId]);
    $schedule = $query->fetch() ?: ['schedule_type' => 'semanal'];
    $query = $pdo->prepare('SELECT * FROM work_schedule_days WHERE schedule_id = ?');
    $query->execute([$scheduleId]);
    $schedule['days'] = array_column($query->fetchAll(), null, 'weekday');
    return $schedule;
}

function employee_schedule_history(PDO $pdo, array $employee): array
{
    $query = $pdo->prepare('SELECT a.*, u.name AS author FROM employee_schedule_assignments a
        LEFT JOIN users u ON u.id = a.created_by WHERE a.employee_id = ? ORDER BY a.effective_from');
    $query->execute([$employee['id']]);
    $history = $query->fetchAll();
    foreach ($history as &$assignment) {
        $assignment['schedule'] = json_decode($assignment['schedule_snapshot'], true, 512, JSON_THROW_ON_ERROR);
    }
    unset($assignment);
    return $history ?: [[
        'effective_from' => '1000-01-01',
        'cycle_start' => $employee['schedule_start_date'],
        'schedule' => schedule_snapshot($pdo, (int)($employee['schedule_id'] ?: 1)),
        'reason' => 'Jornada anterior ao controle de vigências',
    ]];
}

function employee_schedule_on(array $history, string $date): array
{
    $current = $history[0];
    foreach ($history as $assignment) {
        if ($assignment['effective_from'] > $date) {
            break;
        }
        $current = $assignment;
    }
    return $current;
}

function schedule_day_window(array $assignment, string $date): ?array
{
    $schedule = $assignment['schedule'];
    if (is_twelve_by_thirty_six_schedule($schedule)) {
        return is_twelve_by_thirty_six_workday($assignment['cycle_start'], $date)
            ? scheduled_shift_window($date, $schedule) : null;
    }
    $rule = $schedule['days'][(int)(new DateTimeImmutable($date))->format('w')] ?? [];
    if (empty($rule['is_workday']) || empty($rule['start_time']) || empty($rule['end_time'])) {
        return null;
    }
    $start = new DateTimeImmutable($date . ' ' . $rule['start_time']);
    $end = new DateTimeImmutable($date . ' ' . $rule['end_time']);
    return ['start' => $start, 'end' => $end <= $start ? $end->modify('+1 day') : $end];
}

function schedule_shift_entry_end(array $history, array $assignment, array $window): DateTimeImmutable
{
    $end = $window['end']->modify('+4 hours');
    $nextDate = $window['end']->format('Y-m-d');
    $next = employee_schedule_on($history, $nextDate);
    if ($next['effective_from'] !== $assignment['effective_from'] && ($nextWindow = schedule_day_window($next, $nextDate))) {
        $gap = $nextWindow['start']->getTimestamp() - $window['end']->getTimestamp();
        $end = min($end, $window['end']->modify('+' . max(0, intdiv($gap - 1, 2)) . ' seconds'));
    }
    return $end;
}

function save_employee_schedule(PDO $pdo, int $employeeId, array $proposal, int $userId): void
{
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT * FROM employees WHERE id = ? FOR UPDATE');
        $query->execute([$employeeId]);
        $employee = $query->fetch();
        if (!$employee || $employee['status'] === 'desligado') {
            throw new DomainException('Funcionário indisponível para uma nova jornada.');
        }
        $history = employee_schedule_history($pdo, $employee);
        $latest = end($history);
        if ($proposal['effective_from'] <= $latest['effective_from']) {
            throw new DomainException('A vigência deve ser posterior à última mudança registrada.');
        }
        if ($employee['admission_date'] && $proposal['effective_from'] < $employee['admission_date']) {
            throw new DomainException('A vigência não pode ser anterior à admissão.');
        }
        $firstAffectedDate = $proposal['effective_from'];
        $previousDate = (new DateTimeImmutable($firstAffectedDate))->modify('-1 day')->format('Y-m-d');
        $previous = employee_schedule_on($history, $previousDate);
        if (is_twelve_by_thirty_six_schedule($previous['schedule']) && ($window = schedule_day_window($previous, $previousDate))
            && $window['end']->format('Y-m-d') === $firstAffectedDate && schedule_day_window($proposal, $firstAffectedDate)) {
            $firstAffectedDate = $previousDate;
        }
        $query = $pdo->prepare("SELECT competence FROM time_bank_closings
            WHERE employee_id = ? AND competence >= ? AND status = 'fechado' ORDER BY competence LIMIT 1 FOR UPDATE");
        $query->execute([$employeeId, substr($firstAffectedDate, 0, 7)]);
        if ($competence = $query->fetchColumn()) {
            throw new DomainException('Reabra a competência ' . month_br($competence) . ' antes de registrar a mudança.');
        }
        $insert = $pdo->prepare('INSERT INTO employee_schedule_assignments
            (employee_id, effective_from, schedule_snapshot, cycle_start, reason, created_by) VALUES (?, ?, ?, ?, ?, ?)');
        if (!isset($history[0]['created_at'])) {
            $baseline = $history[0];
            $insert->execute([$employeeId, $baseline['effective_from'], json_encode($baseline['schedule'], JSON_THROW_ON_ERROR), $baseline['cycle_start'], $baseline['reason'], null]);
        }
        $insert->execute([$employeeId, $proposal['effective_from'], json_encode($proposal['schedule'], JSON_THROW_ON_ERROR), $proposal['cycle_start'], $proposal['reason'], $userId]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function employee_schedule_preview(array $history, array $proposal): array
{
    $history[] = $proposal;
    $monday = (new DateTimeImmutable($proposal['effective_from']))->modify('monday this week');
    $days = [];
    $alerts = [];
    $total = 0;
    $previousEnd = null;
    $minimumRest = 11;
    for ($offset = -3; $offset < 7; $offset++) {
        $day = $monday->modify(sprintf('%+d days', $offset));
        $date = $day->format('Y-m-d');
        $assignment = employee_schedule_on($history, $date);
        $schedule = $assignment['schedule'];
        $minutes = 0;
        $window = schedule_day_window($assignment, $date);
        if (is_twelve_by_thirty_six_schedule($schedule)) {
            if ($window) {
                $minutes = calculate_expected_minutes($schedule['shift_start_time'], $schedule['shift_break_start'], $schedule['shift_break_end'], $schedule['shift_end_time']);
            }
        } else {
            $rule = $schedule['days'][(int)$day->format('w')] ?? [];
            if (!empty($rule['is_workday'])) {
                $minutes = (int)$rule['expected_minutes'];
            }
        }
        if ($window) {
            if ($offset >= 0 && $previousEnd && $window['start']->getTimestamp() - $previousEnd->getTimestamp() < $minimumRest * 3600) {
                $alerts[] = 'Descanso inferior à referência de ' . $minimumRest . 'h antes de ' . date_br($date) . '.';
            }
            $previousEnd = $window['end'];
            $minimumRest = is_twelve_by_thirty_six_schedule($schedule) ? 36 : 11;
        }
        if ($offset >= 0) {
            $total += $minutes;
            $days[] = ['date' => $date, 'name' => $schedule['name'] ?? 'Jornada padrão', 'minutes' => $minutes];
        }
    }
    if ($total > 44 * 60) {
        $alerts[] = 'Carga acima da referência de 44h na semana da mudança.';
    }
    return ['days' => $days, 'total' => $total, 'alerts' => $alerts];
}

function schedule_used_by_legacy_employee(PDO $pdo, int $scheduleId): bool
{
    $query = $pdo->prepare('SELECT 1 FROM employees e WHERE COALESCE(e.schedule_id, 1) = ?
        AND NOT EXISTS (SELECT 1 FROM employee_schedule_assignments a WHERE a.employee_id = e.id) LIMIT 1');
    $query->execute([$scheduleId]);
    return (bool)$query->fetchColumn();
}
