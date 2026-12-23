<?php

require_manage();
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('time_report');
}

$employeeId = (int)($_POST['employee_id'] ?? 0);
$date = $_POST['entry_date'] ?? '';
$dateObject = is_string($date) ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
if (!$employeeId || !$dateObject || $dateObject->format('Y-m-d') !== $date) {
    redirect('time_report');
}
$filters = [
    'employee_id' => $employeeId,
    'filter_mode' => $_POST['filter_mode'] ?? 'competence',
    'competence' => $_POST['competence'] ?? substr($date, 0, 7),
    'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
    'end_date' => $_POST['end_date'] ?? date('Y-m-t'),
];
$confirmPartial = ($_POST['confirm_partial'] ?? '') === '1';
$times = array_values(array_filter(array_map('trim', $_POST['times'] ?? [])));
sort($times);
$reason = trim($_POST['reason'] ?? '');
$pdo = db();

try {
    foreach ($times as $time) {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time)) {
            throw new DomainException('Informe horários válidos antes de salvar.');
        }
    }
    if ($reason === '' || mb_strlen($reason) > 1000) {
        throw new DomainException('Informe um motivo de até 1.000 caracteres.');
    }
    if ($confirmPartial && (count($times) !== 2 || $times[0] === $times[1])) {
        throw new DomainException('Para confirmar jornada parcial, preencha somente uma entrada e uma saída com horários diferentes.');
    }

    $pdo->beginTransaction();
    $employeeStmt = $pdo->prepare('SELECT employee_code, full_name FROM employees WHERE id = ? FOR UPDATE');
    $employeeStmt->execute([$employeeId]);
    $employee = $employeeStmt->fetch();
    if (!$employee) {
        throw new DomainException('Funcionário não encontrado.');
    }
    if (time_bank_date_is_closed($employeeId, $date)) {
        $pdo->rollBack();
        set_flash('Esta competência está fechada. Reabra o mês antes de alterar as batidas.');
        redirect('time_report', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => substr($date, 0, 7)]);
    }

    $dayBefore = calculate_time_bank($employeeId, $date, $date)['days'][0] ?? [];
    if ($confirmPartial && empty($dayBefore['can_confirm_partial'])) {
        throw new DomainException('A jornada parcial só pode ser confirmada em um dia com previsão de quatro batidas e sem justificativa.');
    }
    $stmt = $pdo->prepare('SELECT * FROM point_entries WHERE employee_id = ? AND entry_date = ? ORDER BY entry_time, id FOR UPDATE');
    $stmt->execute([$employeeId, $date]);
    $existing = $stmt->fetchAll();
    $dayEntries = $dayBefore['entries'] ?? $existing;
    foreach ([...$existing, ...$dayEntries] as $entry) {
        if (($entry['source'] ?? 'importado') === 'importado' && !is_time_bank_manager()) {
            throw new DomainException('Somente Diretor ou Gerente pode corrigir batidas importadas.');
        }
    }

    $existingTimes = array_map(static fn(array $entry): string => substr((string)$entry['entry_time'], 0, 5), $dayEntries);
    sort($existingTimes);
    $wasConfirmed = !empty($dayBefore['partial_confirmed']);
    $keepPunches = ($confirmPartial || $wasConfirmed) && $existingTimes === $times && $dayBefore['worked'] > 0;
    if (!$keepPunches) {
        if (($confirmPartial || $wasConfirmed) && count($dayEntries) !== count(array_filter($dayEntries, static fn(array $entry): bool => $entry['entry_date'] === $date))) {
            throw new DomainException('Para confirmar um plantão que atravessa a meia-noite, primeiro corrija as batidas nas datas correspondentes e confirme o par sem alterá-lo.');
        }
        $source = $existing ? 'corrigido' : 'manual';
        $pdo->prepare('DELETE FROM point_entries WHERE employee_id = ? AND entry_date = ?')->execute([$employeeId, $date]);
        $insert = $pdo->prepare('INSERT INTO point_entries (employee_id, employee_ref, employee_name, entry_date, entry_time, direction, source, raw_line) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($times as $index => $time) {
            $insert->execute([$employeeId, $employee['employee_code'], $employee['full_name'], $date, $time . ':00',
                $index % 2 === 0 ? 'entrada' : 'saida', $source, 'Ajuste manual na folha de ponto: ' . $reason]);
        }
    }
    if ($confirmPartial) {
        $dayAfter = $keepPunches ? $dayBefore : (calculate_time_bank($employeeId, $date, $date)['days'][0] ?? []);
        if (empty($dayAfter['can_confirm_partial']) || count($dayAfter['entries'] ?? []) !== 2 || $dayAfter['worked'] <= 0) {
            throw new DomainException('A entrada e a saída precisam formar um par válido na jornada deste dia.');
        }
        $pdo->prepare('INSERT INTO time_partial_day_confirmations (employee_id, work_date, punches, reason, confirmed_by)
            VALUES (?, ?, ?, ?, ?)')->execute([$employeeId, $date, time_partial_day_punches($dayAfter['entries']), $reason, current_user()['id']]);
    } elseif ($wasConfirmed) {
        $pdo->prepare('INSERT INTO time_partial_day_confirmations (employee_id, work_date, punches, reason, confirmed_by)
            VALUES (?, ?, ?, ?, ?)')->execute([$employeeId, $date, '', $reason, current_user()['id']]);
    }
    $pdo->commit();
    set_flash($confirmPartial ? 'Jornada parcial confirmada. O resultado entrou no saldo.' : 'Batidas salvas.', 'success');
} catch (DomainException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash($error->getMessage());
    redirect('time_report', $filters + ['edit_date' => $date]);
}

redirect('time_report', $filters);
