<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$weekdays = [1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado', 0 => 'Domingo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($id && schedule_used_by_legacy_employee(db(), $id)) {
        set_flash('Esta jornada está em uso no histórico. Cadastre um novo modelo e registre a vigência no funcionário.');
        redirect('schedules');
    }
    $name = trim($_POST['name']);
    $scheduleType = $_POST['schedule_type'] ?? 'semanal';
    $shiftCode = $_POST['shift_code'] ?? '';
    $late = (int)($_POST['late_tolerance_minutes'] ?? 5);
    $extra = (int)($_POST['extra_tolerance_minutes'] ?? 10);

    if (!in_array($scheduleType, ['semanal', 'doze_por_trinta_e_seis'], true)) {
        $scheduleType = 'semanal';
    }

    $shiftStart = null;
    $shiftBreakStart = null;
    $shiftBreakEnd = null;
    $shiftEnd = null;
    if ($scheduleType === 'doze_por_trinta_e_seis') {
        $shiftTimes = [
            'diurno' => ['07:00', '19:00'],
            'noturno' => ['19:00', '07:00'],
        ];
        if (!isset($shiftTimes[$shiftCode])) {
            set_flash('Selecione o turno diurno ou noturno para a jornada 12x36.');
            redirect('schedule_form', $id ? ['id' => $id] : []);
        }
        $shiftStart = $shiftTimes[$shiftCode][0];
        $shiftEnd = $shiftTimes[$shiftCode][1];
        $shiftBreakStart = $_POST['shift_break_start'] ?: null;
        $shiftBreakEnd = $_POST['shift_break_end'] ?: null;
        $expected = calculate_expected_minutes($shiftStart, $shiftBreakStart, $shiftBreakEnd, $shiftEnd, true);
        if (!$shiftBreakStart || !$shiftBreakEnd || $expected !== 660) {
            set_flash('A jornada 12x36 exige intervalo descontado de uma hora dentro do plantão.');
            redirect('schedule_form', $id ? ['id' => $id] : []);
        }
    }

    $stmt = db()->prepare('SELECT id FROM work_schedules WHERE name = ? AND id <> ? LIMIT 1');
    $stmt->execute([$name, $id ?: 0]);
    if ($stmt->fetch()) {
        set_flash('Já existe uma jornada cadastrada com este nome.');
        redirect('schedule_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        db()->prepare('UPDATE work_schedules SET name = ?, schedule_type = ?, shift_code = ?, shift_start_time = ?, shift_break_start = ?, shift_break_end = ?, shift_end_time = ?, late_tolerance_minutes = ?, extra_tolerance_minutes = ? WHERE id = ?')->execute([$name, $scheduleType, $scheduleType === 'doze_por_trinta_e_seis' ? $shiftCode : null, $shiftStart, $shiftBreakStart, $shiftBreakEnd, $shiftEnd, $late, $extra, $id]);
        db()->prepare('DELETE FROM work_schedule_days WHERE schedule_id = ?')->execute([$id]);
    } else {
        db()->prepare('INSERT INTO work_schedules (name, schedule_type, shift_code, shift_start_time, shift_break_start, shift_break_end, shift_end_time, late_tolerance_minutes, extra_tolerance_minutes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([$name, $scheduleType, $scheduleType === 'doze_por_trinta_e_seis' ? $shiftCode : null, $shiftStart, $shiftBreakStart, $shiftBreakEnd, $shiftEnd, $late, $extra]);
        $id = (int)db()->lastInsertId();
    }

    if ($scheduleType === 'doze_por_trinta_e_seis') {
        redirect('schedules');
    }

    $insert = db()->prepare('INSERT INTO work_schedule_days (schedule_id, weekday, is_workday, start_time, break_start, break_end, has_break, end_time, expected_minutes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($weekdays as $weekday => $label) {
        $isWorkday = isset($_POST['is_workday'][$weekday]) ? 1 : 0;
        $hasBreak = isset($_POST['has_break'][$weekday]) ? 1 : 0;
        $start = $_POST['start_time'][$weekday] ?: null;
        $breakStart = $hasBreak ? ($_POST['break_start'][$weekday] ?: null) : null;
        $breakEnd = $hasBreak ? ($_POST['break_end'][$weekday] ?: null) : null;
        $end = $_POST['end_time'][$weekday] ?: null;
        $expected = $isWorkday ? calculate_expected_minutes($start, $breakStart, $breakEnd, $end, (bool)$hasBreak) : 0;
        $insert->execute([$id, $weekday, $isWorkday, $start, $breakStart, $breakEnd, $hasBreak, $end, $expected]);
    }

    redirect('schedules');
}

$schedule = ['id' => 0, 'name' => 'Jornada padrão 44h', 'schedule_type' => 'semanal', 'shift_code' => '', 'shift_break_start' => '', 'shift_break_end' => '', 'late_tolerance_minutes' => 5, 'extra_tolerance_minutes' => 10];
$days = [];
foreach ($weekdays as $weekday => $label) {
    $days[$weekday] = ['weekday' => $weekday, 'is_workday' => 0, 'has_break' => 0, 'start_time' => '', 'break_start' => '', 'break_end' => '', 'end_time' => ''];
}

if ($id) {
    $stmt = db()->prepare('SELECT * FROM work_schedules WHERE id = ?');
    $stmt->execute([$id]);
    $schedule = $stmt->fetch() ?: $schedule;
    $stmt = db()->prepare('SELECT * FROM work_schedule_days WHERE schedule_id = ?');
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $day) {
        $days[(int)$day['weekday']] = $day;
    }
} else {
    foreach ([1, 2, 3, 4] as $weekday) {
        $days[$weekday] = ['weekday' => $weekday, 'is_workday' => 1, 'has_break' => 1, 'start_time' => '07:30', 'break_start' => '11:30', 'break_end' => '13:00', 'end_time' => '18:00'];
    }
    $days[5] = ['weekday' => 5, 'is_workday' => 1, 'has_break' => 1, 'start_time' => '07:30', 'break_start' => '11:30', 'break_end' => '13:00', 'end_time' => '17:00'];
}

render('schedules/form.php', [
    'title' => $id ? 'Editar jornada' : 'Nova jornada',
    'schedule' => $schedule,
    'days' => $days,
    'weekdays' => $weekdays,
]);
