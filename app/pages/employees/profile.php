<?php

require_manage();
$employeeId = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT e.*, j.name AS job_name, d.name AS department_name FROM employees e
    LEFT JOIN jobs j ON j.id = e.job_id LEFT JOIN departments d ON d.id = e.department_id WHERE e.id = ?');
$stmt->execute([$employeeId]);
$employee = $stmt->fetch();
if (!$employee) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}
$tabs = [
    'dados' => 'Dados', 'documentos' => 'Documentos', 'ponto' => 'Ponto e jornada',
    'ferias' => 'Férias e ocorrências', 'holerites' => 'Holerites', 'equipamentos' => 'Equipamentos',
];
$tab = $_GET['tab'] ?? 'dados';
$tab = isset($tabs[$tab]) ? $tab : 'dados';
$filter = ['employee_id' => $employeeId];
$shortcuts = [
    'documentos' => ['Consultar documentos' => url('documents', $filter)],
    'ponto' => ['Folha de ponto' => url('time_report', $filter), 'Banco de horas' => url('time_bank', $filter)],
    'ferias' => ['Férias' => url('vacations', $filter), 'Ocorrências' => url('occurrences', $filter), 'Advertências' => url('warnings', $filter)],
    'holerites' => ['Consultar holerites' => url('payslips', $filter)],
    'equipamentos' => [
        'EPI' => url('epi_deliveries', $filter + ['sheet_type' => 'epi']),
        'EPC' => url('epi_deliveries', $filter + ['sheet_type' => 'epc']),
        'Equipamentos individuais' => url('epi_deliveries', $filter + ['sheet_type' => 'equipamento_individual']),
        'Relatório de fichas' => url('ficha_reports', $filter),
        'Conferências mensais' => url('equipment_checklists', $filter),
        'Relatório de perdas' => url('equipment_losses', $filter),
    ],
];
if (is_time_bank_manager()) {
    $shortcuts['ponto']['Vigências da jornada'] = url('employee_schedule', ['id' => $employeeId]);
}
render('employees/profile.php', compact('employee', 'employeeId', 'tabs', 'tab', 'shortcuts') + ['title' => 'Ficha do funcionário']);
