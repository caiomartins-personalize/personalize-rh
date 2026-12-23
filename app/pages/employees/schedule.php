<?php

require_manage();
verify_csrf();
if (!is_time_bank_manager()) {
    http_response_code(403);
    render('errors/403.php');
    exit;
}

$employeeId = (int)($_GET['id'] ?? 0);
$pdo = db();
$query = $pdo->prepare('SELECT * FROM employees WHERE id = ?');
$query->execute([$employeeId]);
$employee = $query->fetch();
if (!$employee) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}

$history = employee_schedule_history($pdo, $employee);
$schedules = $pdo->query('SELECT id, name, schedule_type FROM work_schedules WHERE active = 1 ORDER BY name')->fetchAll();
$form = ['schedule_id' => '', 'effective_from' => '', 'cycle_start' => '', 'reason' => ''];
$preview = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) {
        $form[$key] = trim($_POST[$key] ?? '');
    }
    try {
        $schedule = schedule_snapshot($pdo, (int)$form['schedule_id']);
        if (empty($schedule['active'])) {
            throw new DomainException('Selecione um modelo de jornada ativo.');
        }
        $effective = DateTimeImmutable::createFromFormat('!Y-m-d', $form['effective_from']);
        if (!$effective || $effective->format('Y-m-d') !== $form['effective_from']
            || $form['effective_from'] <= end($history)['effective_from']
            || ($employee['admission_date'] && $form['effective_from'] < $employee['admission_date'])) {
            throw new DomainException('Informe uma vigência posterior à última mudança e igual ou posterior à admissão.');
        }
        $cycleStart = null;
        if (is_twelve_by_thirty_six_schedule($schedule)) {
            $cycle = DateTimeImmutable::createFromFormat('!Y-m-d', $form['cycle_start']);
            if (!$cycle || $cycle->format('Y-m-d') !== $form['cycle_start']
                || !in_array($form['cycle_start'], [$form['effective_from'], $effective->modify('+1 day')->format('Y-m-d')], true)) {
                throw new DomainException('Informe o primeiro plantão no dia da vigência ou no dia seguinte.');
            }
            $cycleStart = $form['cycle_start'];
        }
        if ($form['reason'] === '' || mb_strlen($form['reason']) > 255) {
            throw new DomainException('Informe um motivo de até 255 caracteres.');
        }
        $proposal = ['schedule' => $schedule, 'effective_from' => $form['effective_from'], 'cycle_start' => $cycleStart, 'reason' => $form['reason']];
        $preview = employee_schedule_preview($history, $proposal);
        $fingerprint = hash('sha256', json_encode([$employeeId, $proposal, $history], JSON_THROW_ON_ERROR));
        if (($_POST['action'] ?? '') === 'save') {
            if (!hash_equals($fingerprint, $_SESSION['schedule_preview'] ?? '')) {
                throw new DomainException('A proposta mudou. Confira a nova prévia antes de registrar.');
            }
            save_employee_schedule($pdo, $employeeId, $proposal, (int)current_user()['id']);
            unset($_SESSION['schedule_preview']);
            set_flash('Vigência registrada com sucesso.', 'success');
            redirect('employee_schedule', ['id' => $employeeId]);
        }
        $_SESSION['schedule_preview'] = $fingerprint;
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
        if (isset($fingerprint)) {
            $_SESSION['schedule_preview'] = $fingerprint;
        }
    }
}
render('employees/schedule.php', [
    'title' => 'Vigências da jornada',
    'employee' => $employee,
    'history' => array_reverse($history),
    'schedules' => $schedules,
    'form' => $form,
    'preview' => $preview,
    'error' => $error,
]);
