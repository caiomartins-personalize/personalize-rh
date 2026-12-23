<?php

require_manage();
if (!in_array(current_user()['role'], ['diretor', 'gerente'], true)) {
    http_response_code(403);
    render('errors/403.php');
    exit;
}
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? $startDate;
    $closedCompetence = time_bank_closed_competence_in_range($employeeId, $startDate, $endDate);
    if ($id) {
        $existingStmt = db()->prepare('SELECT employee_id, start_date, end_date FROM vacations WHERE id = ?');
        $existingStmt->execute([$id]);
        $existing = $existingStmt->fetch();
        if ($existing) {
            $closedCompetence = $closedCompetence ?: time_bank_closed_competence_in_range((int)$existing['employee_id'], $existing['start_date'], $existing['end_date']);
        }
    }
    if ($closedCompetence) {
        set_flash('A competência ' . month_br($closedCompetence) . ' está fechada para este funcionário. Reabra o mês antes de alterar férias que afetam o ponto.');
        redirect('vacation_form', $id ? ['id' => $id] : []);
    }
    if ($id) {
        db()->prepare('UPDATE vacations SET employee_id=?, start_date=?, end_date=?, status=?, notes=? WHERE id=?')
            ->execute([(int)$_POST['employee_id'], $_POST['start_date'], $_POST['end_date'], $_POST['status'], trim($_POST['notes'] ?? ''), $id]);
    } else {
        db()->prepare('INSERT INTO vacations (employee_id, start_date, end_date, status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([(int)$_POST['employee_id'], $_POST['start_date'], $_POST['end_date'], $_POST['status'], trim($_POST['notes'] ?? ''), current_user()['id']]);
    }
    redirect('vacations', ['year' => date('Y', strtotime($_POST['start_date']))]);
}

$vacation = ['id' => 0, 'employee_id' => '', 'start_date' => '', 'end_date' => '', 'status' => 'programada', 'notes' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM vacations WHERE id = ?');
    $stmt->execute([$id]);
    $vacation = $stmt->fetch() ?: $vacation;
}

render('vacations/form.php', [
    'title' => $id ? 'Editar férias' : 'Nova férias',
    'vacation' => $vacation,
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees WHERE status <> "desligado" ORDER BY full_name')->fetchAll(),
]);
