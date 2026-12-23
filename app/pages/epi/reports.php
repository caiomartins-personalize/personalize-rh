<?php

require_manage();

$employeeId = (int)($_GET['employee_id'] ?? 0);
$sheetType = $_GET['sheet_type'] ?? '';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$format = $_GET['format'] ?? '';

$allowedTypes = ['epi', 'epc', 'equipamento_individual'];
if ($sheetType !== '' && !in_array($sheetType, $allowedTypes, true)) {
    $sheetType = '';
}

$where = ['d.delivery_date BETWEEN ? AND ?'];
$params = [$startDate, $endDate];

if ($employeeId) {
    $where[] = 'd.employee_id = ?';
    $params[] = $employeeId;
}

if ($sheetType !== '') {
    $where[] = 'd.sheet_type = ?';
    $params[] = $sheetType;
}

$sql = "SELECT d.*, e.full_name, j.name AS job_name, l.item_name, l.ca, l.validity_months, l.size_option, l.quantity, l.expires_at
    FROM epi_delivery_lines l
    JOIN epi_deliveries d ON d.id = l.delivery_id
    JOIN employees e ON e.id = d.employee_id
    LEFT JOIN jobs j ON j.id = e.job_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY d.delivery_date DESC, e.full_name, l.item_name";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio-fichas-controle.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Data', 'Funcionário', 'Cargo', 'Tipo da ficha', 'Tipo da entrega', 'Item', 'CA', 'Validade', 'Tamanho', 'Quantidade', 'Vencimento', 'Responsável'], ';');
    foreach ($rows as $row) {
        fputcsv($out, [
            date_br($row['delivery_date']),
            $row['full_name'],
            $row['job_name'] ?? '-',
            ficha_type_label($row['sheet_type']),
            epi_delivery_type_label($row['delivery_type']),
            $row['item_name'],
            $row['ca'],
            $row['validity_months'] ? $row['validity_months'] . ' meses' : 'Indeterminada',
            $row['size_option'],
            $row['quantity'],
            date_br($row['expires_at']),
            $row['responsible'],
        ], ';');
    }
    fclose($out);
    exit;
}

render('epi/reports.php', [
    'title' => 'Relatórios de Fichas',
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll(),
    'rows' => $rows,
    'employeeId' => $employeeId,
    'sheetType' => $sheetType,
    'startDate' => $startDate,
    'endDate' => $endDate,
]);
