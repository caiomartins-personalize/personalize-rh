<?php

require_manage();
verify_csrf();

function warning_text(array $template, array $employee, array $data): string
{
    $map = [
        '{funcionario}' => $employee['full_name'] ?? '',
        '{cpf}' => $employee['cpf'] ?? '',
        '{cargo}' => $employee['job'] ?? '',
        '{setor}' => $employee['department'] ?? '',
        '{data_ocorrencia}' => date_br($data['warning_date'] ?? date('Y-m-d')),
        '{motivo}' => $data['reason'] ?? '',
        '{descricao}' => $data['final_text'] ?? '',
        '{empresa}' => config('app_name'),
    ];
    return strtr($template['body'] ?? '', $map);
}

function warning_occurrence_status(string $status): string
{
    return match ($status) {
        'cancelada' => 'cancelado',
        'emitida' => 'concluido',
        default => 'aberto',
    };
}

function save_warning_occurrence(?int $occurrenceId, int $employeeId, string $warningDate, string $reason, string $details, string $status): int
{
    $occurrenceData = [
        $employeeId,
        $warningDate,
        trim($reason),
        trim($details),
        warning_occurrence_status($status),
    ];

    if ($occurrenceId) {
        db()->prepare('UPDATE occurrences SET employee_id=?, start_date=?, title=?, description=?, status=? WHERE id=?')
            ->execute([...$occurrenceData, $occurrenceId]);
        return $occurrenceId;
    }

    db()->prepare('INSERT INTO occurrences (employee_id, type, start_date, title, description, status) VALUES (?, "advertencia", ?, ?, ?, ?)')
        ->execute($occurrenceData);

    return (int)db()->lastInsertId();
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$existingWarning = null;

if ($id) {
    $stmt = db()->prepare('SELECT * FROM warnings WHERE id=?');
    $stmt->execute([$id]);
    $existingWarning = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeStmt = db()->prepare('SELECT e.*, j.name job, d.name department FROM employees e LEFT JOIN jobs j ON j.id=e.job_id LEFT JOIN departments d ON d.id=e.department_id WHERE e.id=?');
    $employeeStmt->execute([(int)$_POST['employee_id']]);
    $employee = $employeeStmt->fetch() ?: [];

    $template = [];
    if ($_POST['template_id']) {
        $stmt = db()->prepare('SELECT * FROM warning_templates WHERE id=?');
        $stmt->execute([(int)$_POST['template_id']]);
        $template = $stmt->fetch() ?: [];
    }

    $finalText = trim($_POST['final_text'] ?? '') ?: warning_text($template, $employee, $_POST);
    $details = $finalText;
    $occurrenceId = save_warning_occurrence(
        $existingWarning ? (int)($existingWarning['occurrence_id'] ?? 0) ?: null : null,
        (int)$_POST['employee_id'],
        $_POST['warning_date'],
        trim($_POST['reason']),
        $details,
        $_POST['status']
    );

    $data = [
        (int)$_POST['employee_id'],
        $_POST['template_id'] ?: null,
        $_POST['warning_date'],
        trim($_POST['reason']),
        $details,
        trim($_POST['witness_1'] ?? ''),
        trim($_POST['witness_2'] ?? ''),
        trim($_POST['responsible']),
        $finalText,
        $_POST['status'],
    ];

    if ($id) {
        db()->prepare('UPDATE warnings SET employee_id=?, template_id=?, warning_date=?, reason=?, details=?, witness_1=?, witness_2=?, responsible=?, final_text=?, status=?, occurrence_id=? WHERE id=?')
            ->execute([...$data, $occurrenceId, $id]);
    } else {
        db()->prepare('INSERT INTO warnings (employee_id, template_id, occurrence_id, warning_date, reason, details, witness_1, witness_2, responsible, final_text, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$data[0], $data[1], $occurrenceId, $data[2], $data[3], $data[4], $data[5], $data[6], $data[7], $data[8], $data[9], current_user()['id']]);
    }

    redirect('warnings');
}

$warning = ['id' => 0, 'employee_id' => '', 'template_id' => '', 'warning_date' => date('Y-m-d'), 'reason' => '', 'details' => '', 'witness_1' => '', 'witness_2' => '', 'responsible' => current_user()['name'], 'final_text' => '', 'status' => 'rascunho'];
if ($existingWarning) {
    $warning = $existingWarning;
}

render('warnings/form.php', [
    'title' => $id ? 'Editar Advertência' : 'Nova Advertência',
    'warning' => $warning,
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll(),
    'templates' => db()->query('SELECT * FROM warning_templates ORDER BY title')->fetchAll(),
]);
