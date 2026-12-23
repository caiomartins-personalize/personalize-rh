<?php

require_manage();
$month = $_GET['month'] ?? date('Y-m');
if (!is_string($month) || !equipment_date_valid($month . '-01') || $month >= '9999-12') {
    $month = date('Y-m');
}
$employeeId = max(0, (int)($_GET['employee_id'] ?? 0));
$types = ['epi' => 'EPI', 'epc' => 'EPC', 'equipamento_individual' => 'Ferramentas e equipamentos individuais'];
$sheetType = $_GET['sheet_type'] ?? '';
$sheetType = is_string($sheetType) && isset($types[$sheetType]) ? $sheetType : '';
$rows = equipment_loss_report_rows(db(), $month, $employeeId, $sheetType);
$confirmedTotal = array_sum(array_column($rows, 'confirmed_quantity'));
$summaries = [];
$confirmedRows = [];
$reviewRows = [];
foreach ($rows as $row) {
    if ($row['confirmed_quantity'] === 0) {
        $reviewRows[] = $row;
        continue;
    }
    $key = (int)$row['employee_id'];
    $confirmedRows[] = $row;
    $summaries[$key] ??= ['name' => $row['full_name'], 'quantity' => 0, 'rows' => []];
    $summaries[$key]['quantity'] += $row['confirmed_quantity'];
    $summaries[$key]['rows'][] = $row;
}

if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="perdas-equipamentos-' . $month . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Mês', 'Data da entrega', 'Funcionário', 'Status do funcionário', 'Tipo', 'Item',
        'Quantidade entregue', 'Quantidade confirmada por perda', 'Situação', 'Motivo', 'Origem da confirmação',
        'Entrega nº', 'Responsável'], ';', '"', '');
    foreach ([...$confirmedRows, ...$reviewRows] as $row) {
        fputcsv($out, [$month, date_br($row['delivery_date']), equipment_loss_csv_text($row['full_name']),
            display_text($row['employee_status']), $types[$row['sheet_type']], equipment_loss_csv_text($row['item_name']),
            (int)$row['quantity'], $row['confirmed_quantity'] ?: '', $row['loss_status'], 'Perda', $row['loss_source'],
            (int)$row['delivery_id'], equipment_loss_csv_text($row['responsible'])], ';', '"', '');
    }
    fclose($out);
    exit;
}

$employees = db()->query('SELECT id, full_name, employee_code, status FROM employees ORDER BY full_name')->fetchAll();
render('epi/losses.php', compact('month', 'employeeId', 'sheetType', 'types', 'employees', 'confirmedTotal', 'summaries', 'reviewRows')
    + ['title' => 'Relatório mensal de perdas']);
