<?php

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT p.*, e.full_name, e.cpf, j.name AS job_name FROM payslips p JOIN employees e ON e.id = p.employee_id LEFT JOIN jobs j ON j.id = e.job_id WHERE p.id = ?');
$stmt->execute([$id]);
$payslip = $stmt->fetch();
if (!$payslip || (!can_manage() && (int)$payslip['employee_id'] !== (int)(current_user()['employee_id'] ?? 0))) {
    http_response_code(404);
    exit('Holerite não encontrado.');
}

$stmt = db()->prepare('SELECT * FROM payslip_lines WHERE payslip_id = ? ORDER BY sort_order, id');
$stmt->execute([$id]);
$lines = $stmt->fetchAll();
$earnings = array_sum(array_map(fn($l) => $l['kind'] === 'provento' ? (float)$l['amount'] : 0, $lines));
$discounts = array_sum(array_map(fn($l) => $l['kind'] === 'desconto' ? (float)$l['amount'] : 0, $lines));

render('payroll/print.php', [
    'title' => 'Impressão de holerite',
    'payslip' => $payslip,
    'lines' => $lines,
    'earnings' => $earnings,
    'discounts' => $discounts,
    'net' => $earnings - $discounts,
]);
