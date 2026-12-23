<?php

function equipment_loss_quantity(mixed $value, int $delivered): ?int
{
    if ($value === '' || $value === null) {
        return null;
    }
    $quantity = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $delivered]]);
    if ($quantity === false) {
        throw new DomainException('A quantidade reposta por perda deve estar entre zero e a quantidade entregue do item.');
    }
    return $quantity;
}

function equipment_loss_report_rows(PDO $pdo, string $month, int $employeeId, string $sheetType): array
{
    $start = new DateTimeImmutable($month . '-01');
    $query = $pdo->prepare("SELECT d.id AS delivery_id, d.employee_id, e.full_name, e.status AS employee_status,
        d.sheet_type, d.delivery_date, d.responsible, l.item_name, l.quantity, l.lost_quantity,
        (SELECT COUNT(*) FROM epi_delivery_lines other WHERE other.delivery_id = d.id) AS line_count
        FROM epi_delivery_lines l
        JOIN epi_deliveries d ON d.id = l.delivery_id
        JOIN employees e ON e.id = d.employee_id
        WHERE d.delivery_date >= ? AND d.delivery_date < ?
          AND (? = 0 OR d.employee_id = ?) AND (? = '' OR d.sheet_type = ?)
          AND (l.lost_quantity > 0 OR (l.lost_quantity IS NULL AND (d.delivery_type = 'perda' OR d.return_reason = 'perda')))
        ORDER BY e.full_name, e.id, d.delivery_date, d.id, l.id");
    $query->execute([$start->format('Y-m-d'), $start->modify('+1 month')->format('Y-m-d'), $employeeId, $employeeId, $sheetType, $sheetType]);
    $rows = $query->fetchAll();
    foreach ($rows as &$row) {
        $legacy = $row['lost_quantity'] === null;
        $clearLegacy = $legacy && (int)$row['line_count'] === 1 && (int)$row['quantity'] === 1;
        $row['confirmed_quantity'] = $clearLegacy ? 1 : (int)$row['lost_quantity'];
        $row['loss_status'] = $row['confirmed_quantity'] ? 'Confirmada' : 'A revisar';
        $row['loss_source'] = $legacy ? 'Motivo da entrega (legado)' : 'Perda marcada no item';
    }
    unset($row);
    return $rows;
}

function equipment_loss_csv_text(?string $value): string
{
    $value ??= '';
    return preg_match('/^(?:[\t\r\n]|\s*[=+\-@])/u', $value) ? "'" . $value : $value;
}
