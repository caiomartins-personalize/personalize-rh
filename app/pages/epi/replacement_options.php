<?php

require_manage();
header('Content-Type: application/json; charset=utf-8');
$date = (string)($_GET['date'] ?? '');
$employeeId = (int)($_GET['employee_id'] ?? 0);
$type = $_GET['sheet_type'] ?? '';
if (!$employeeId || !equipment_date_valid($date) || !in_array($type, ['epi', 'equipamento_individual'], true)) {
    echo '[]';
    return;
}
$items = [];
foreach (equipment_inventory(db(), $employeeId, $date, (int)($_GET['delivery_id'] ?? 0)) as $line) {
    if ($line['sheet_type'] === $type) {
        $items[] = ['id' => (int)$line['id'], 'label' => $line['item_name'] . ' · ' . date_br($line['delivery_date'])
            . ' · ' . $line['quantity'] . ' un.' . ($line['review'] ? ' · A revisar' : '')];
    }
}
echo json_encode($items, JSON_THROW_ON_ERROR);
