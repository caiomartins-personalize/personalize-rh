<?php

require_manage();

$requestedSheetType = $_GET['sheet_type'] ?? 'epi';
$sheetType = in_array($requestedSheetType, ['epi', 'epc', 'equipamento_individual'], true) ? $requestedSheetType : 'epi';
$expiringOnly = ($_GET['view'] ?? '') === 'expiring';
$sheetLabel = ficha_type_label($sheetType);
$sheetShortLabel = ficha_type_short_label($sheetType);
$employeeId = (int)($_GET['employee_id'] ?? 0);
$deliveryType = trim($_GET['delivery_type'] ?? '');
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$employees = db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll();

$expiringSql = "SELECT l.*, d.delivery_date, e.full_name, e.cpf, e.employee_code " . expiring_equipment_sql();
$expiringParams = [$sheetType];
if ($employeeId > 0) {
    $expiringSql .= ' AND d.employee_id = ?';
    $expiringParams[] = $employeeId;
}
$expiringSql .= ' ORDER BY l.expires_at' . ($expiringOnly ? '' : ' LIMIT 50');
$expiringStmt = db()->prepare($expiringSql);
$expiringStmt->execute($expiringParams);
$expiring = $expiringStmt->fetchAll();

$deliveriesSql = "SELECT d.*, e.full_name, e.cpf, e.employee_code
    FROM epi_deliveries d
    JOIN employees e ON e.id = d.employee_id
    WHERE d.sheet_type = ?";
$deliveriesParams = [$sheetType];

if ($employeeId > 0) {
    $deliveriesSql .= ' AND d.employee_id = ?';
    $deliveriesParams[] = $employeeId;
}
if (in_array($deliveryType, ['admissao', 'periodico_troca', 'mudanca_funcao', 'primeira_entrega', 'perda', 'reforco_seguranca', 'atualizacao_normas'], true)) {
    $deliveriesSql .= ' AND d.delivery_type = ?';
    $deliveriesParams[] = $deliveryType;
}
if ($startDate !== '') {
    $deliveriesSql .= ' AND d.delivery_date >= ?';
    $deliveriesParams[] = $startDate;
}
if ($endDate !== '') {
    $deliveriesSql .= ' AND d.delivery_date <= ?';
    $deliveriesParams[] = $endDate;
}

$deliveriesSql .= ' ORDER BY d.delivery_date DESC, d.id DESC LIMIT 100';
$deliveriesStmt = db()->prepare($deliveriesSql);
$deliveriesStmt->execute($deliveriesParams);
$deliveries = $deliveriesStmt->fetchAll();

$selectedEmployee = null;
if ($employeeId > 0) {
    foreach ($employees as $employee) {
        if ((int)$employee['id'] === $employeeId) {
            $selectedEmployee = $employee;
            break;
        }
    }
}

render('epi/deliveries.php', [
    'title' => 'Controle de ' . $sheetShortLabel,
    'deliveries' => $deliveries,
    'expiring' => $expiring,
    'expiringOnly' => $expiringOnly,
    'employees' => $employees,
    'employeeId' => $employeeId,
    'selectedEmployee' => $selectedEmployee,
    'deliveryType' => $deliveryType,
    'startDate' => $startDate,
    'endDate' => $endDate,
    'sheetType' => $sheetType,
    'sheetLabel' => $sheetLabel,
    'sheetShortLabel' => $sheetShortLabel,
]);
