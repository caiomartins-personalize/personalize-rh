<?php

require_manage();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM point_imports WHERE id = ?');
$stmt->execute([$id]);
$import = $stmt->fetch();
if (!$import) {
    http_response_code(404);
    exit('Importação não encontrada.');
}

$stmt = db()->prepare('SELECT employee_code, employee_name, employee_id, status, reason, COUNT(*) total
    FROM point_import_logs WHERE import_id = ?
    GROUP BY employee_code, employee_name, employee_id, status, reason
    ORDER BY employee_id IS NULL, employee_name, employee_code, status');
$stmt->execute([$id]);
$summaryRows = $stmt->fetchAll();

$stmt = db()->prepare('SELECT * FROM point_import_logs WHERE import_id = ? ORDER BY employee_id IS NULL, employee_name, employee_code, entry_date, entry_time, id');
$stmt->execute([$id]);
$logs = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="relatorio-importacao-ponto-' . $id . '.csv"');
$out = fopen('php://output', 'w');

fputcsv($out, ['Relatório da importação de ponto'], ';');
fputcsv($out, ['Arquivo', $import['original_file']], ';');
fputcsv($out, ['Data da importação', $import['created_at']], ';');
fputcsv($out, [], ';');
fputcsv($out, ['Resumo por funcionário/código'], ';');
fputcsv($out, ['Funcionário/Código', 'Importados', 'Duplicados ignorados', 'Descartados', 'Motivos'], ';');

$grouped = [];
foreach ($summaryRows as $row) {
    $key = $row['employee_id']
        ? $row['employee_name']
        : ($row['employee_code'] ? 'Cod ' . $row['employee_code'] : ($row['employee_name'] ?: 'Arquivo'));

    $grouped[$key] ??= ['importado' => 0, 'duplicado' => 0, 'descartado' => 0, 'reasons' => []];
    $grouped[$key][$row['status']] += (int)$row['total'];
    if ($row['status'] !== 'importado' && $row['reason']) {
        $grouped[$key]['reasons'][$row['reason']] = true;
    }
}

foreach ($grouped as $name => $row) {
    fputcsv($out, [$name, $row['importado'], $row['duplicado'], $row['descartado'], implode(' | ', array_keys($row['reasons']))], ';');
}

fputcsv($out, [], ';');
fputcsv($out, ['Detalhamento dos registros'], ';');
fputcsv($out, ['Código', 'Funcionário identificado', 'Data', 'Hora', 'Tipo', 'Status', 'Motivo', 'Linha original'], ';');
foreach ($logs as $logRow) {
    fputcsv($out, [$logRow['employee_code'], $logRow['employee_name'], $logRow['entry_date'], $logRow['entry_time'], $logRow['direction'], $logRow['status'], $logRow['reason'], $logRow['raw_line']], ';');
}

fclose($out);
exit;
