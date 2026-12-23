<?php

$employeeId = can_manage() ? (int)($_GET['employee_id'] ?? 0) : (int)(current_user()['employee_id'] ?? 0);
$competence = trim($_GET['competence'] ?? '');
$payslipType = $_GET['payslip_type'] ?? '';
$payslipType = isset(payroll_types()[$payslipType]) ? $payslipType : '';
$employees = can_manage()
    ? db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll()
    : [];

$sql = 'SELECT p.*, e.full_name, e.cpf, e.employee_code
    FROM payslips p
    JOIN employees e ON e.id = p.employee_id';
$conditions = [];
$params = [];

if (!can_manage()) {
    $conditions[] = 'p.employee_id = ?';
    $params[] = $employeeId;
} elseif ($employeeId > 0) {
    $conditions[] = 'p.employee_id = ?';
    $params[] = $employeeId;
}

if (preg_match('/^\d{4}-\d{2}$/', $competence)) {
    $conditions[] = 'p.competence = ?';
    $params[] = $competence;
}
if ($payslipType !== '') {
    $conditions[] = 'p.payslip_type = ?';
    $params[] = $payslipType;
}

if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY p.competence DESC, e.full_name';
$stmt = db()->prepare($sql);
$stmt->execute($params);

$selectedEmployee = null;
if (can_manage() && $employeeId > 0) {
    foreach ($employees as $employee) {
        if ((int)$employee['id'] === $employeeId) {
            $selectedEmployee = $employee;
            break;
        }
    }
}

render('payroll/payslips.php', [
    'title' => can_manage() ? 'Holerites' : 'Meus holerites',
    'payslips' => $stmt->fetchAll(),
    'employees' => $employees,
    'employeeId' => $employeeId,
    'selectedEmployee' => $selectedEmployee,
    'competence' => $competence,
    'payslipType' => $payslipType,
]);
