<?php

require_manage();
verify_csrf();
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$checklist = null;
$items = [];
$employeeId = (int)($_POST['employee_id'] ?? $_GET['employee_id'] ?? 0);
$inspectionDate = (string)($_POST['inspection_date'] ?? date('Y-m-d'));
$reason = trim((string)($_POST['reason'] ?? ''));
$notes = trim((string)($_POST['notes'] ?? ''));
$error = null;
$questions = [
    'lost' => 'Houve relato de perda?',
    'good_condition' => 'Está em bom estado?',
    'needs_replacement' => 'Precisa substituir?',
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM equipment_checklists WHERE id = ?');
    $stmt->execute([$id]);
    $checklist = $stmt->fetch();
    if (!$checklist) {
        http_response_code(404);
        render('errors/404.php');
        exit;
    }
    $items = json_decode($checklist['items'], true, 512, JSON_THROW_ON_ERROR);
    if (!isset($_POST['notes'])) {
        $notes = $checklist['notes'] ?? '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if (!$id && in_array($action, ['create', 'create_print'], true)) {
            if (!equipment_date_valid($inspectionDate) || $inspectionDate > date('Y-m-d')) {
                throw new DomainException('Informe uma data de conferência válida, até hoje.');
            }
            if (mb_strlen($reason) > 255) {
                throw new DomainException('O motivo deve ter até 255 caracteres.');
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT e.id, e.full_name, j.name AS job_name FROM employees e
                LEFT JOIN jobs j ON j.id = e.job_id WHERE e.id = ? AND e.status = 'ativo' FOR UPDATE");
            $stmt->execute([$employeeId]);
            $employee = $stmt->fetch();
            if (!$employee) {
                throw new DomainException('Selecione um funcionário ativo.');
            }
            $month = substr($inspectionDate, 0, 7) . '-01';
            $stmt = $pdo->prepare('SELECT id FROM equipment_checklists WHERE employee_id = ? AND inspection_date BETWEEN ? AND ? LIMIT 1');
            $stmt->execute([$employeeId, $month, (new DateTimeImmutable($month))->format('Y-m-t')]);
            if ($stmt->fetchColumn() && $reason === '') {
                throw new DomainException('Já existe uma conferência para este funcionário neste mês. Informe o motivo da conferência adicional.');
            }
            $snapshot = equipment_checklist_items(equipment_inventory($pdo, $employeeId, $inspectionDate));
            $stmt = $pdo->prepare('INSERT INTO equipment_checklists
                (employee_id, employee_name, job_name, inspection_date, responsible_id, responsible_name, reason, items)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$employeeId, $employee['full_name'], $employee['job_name'], $inspectionDate,
                current_user()['id'], current_user()['name'], $reason ?: null, json_encode($snapshot, JSON_THROW_ON_ERROR)]);
            $newId = (int)$pdo->lastInsertId();
            $pdo->commit();
            if ($action === 'create_print') {
                redirect('equipment_checklist_print', ['id' => $newId, 'blank' => 1]);
            }
            redirect('equipment_checklist', ['id' => $newId]);
        }
        if ($checklist && in_array($action, ['save', 'complete'], true)) {
            $incomplete = false;
            foreach ($items as $position => &$item) {
                foreach ($questions as $key => $label) {
                    $answer = $_POST['answers'][$position][$key] ?? '';
                    $item[$key] = in_array($answer, ['sim', 'nao'], true) ? $answer : '';
                    $incomplete = $incomplete || $item[$key] === '';
                }
            }
            unset($item);
            if (mb_strlen($notes) > 8000) {
                throw new DomainException('As observações devem ter até 8.000 caracteres.');
            }
            if ($action === 'complete' && ($incomplete || (!$items && $notes === ''))) {
                throw new DomainException('Responda todas as perguntas para concluir. Se não houver itens, registre o resultado nas observações.');
            }
            $stmt = $pdo->prepare("UPDATE equipment_checklists SET items = ?, notes = ?, status = ?,
                completed_at = ?, completed_by = ? WHERE id = ? AND status = 'pendente'");
            $complete = $action === 'complete';
            $stmt->execute([json_encode($items, JSON_THROW_ON_ERROR), $notes, $complete ? 'concluido' : 'pendente',
                $complete ? date('Y-m-d H:i:s') : null, $complete ? current_user()['id'] : null, $id]);
            if (!$stmt->rowCount() && $complete) {
                throw new DomainException('Esta conferência já foi concluída. Consulte o registro atualizado.');
            }
            set_flash($complete ? 'Conferência concluída.' : 'Conferência salva como pendente.', 'success');
            redirect('equipment_checklist', ['id' => $id]);
        }
        throw new DomainException('Ação de conferência inválida.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    }
}

$employees = $checklist ? [] : $pdo->query("SELECT id, full_name, employee_code FROM employees WHERE status = 'ativo' ORDER BY full_name")->fetchAll();
render('epi/checklist.php', compact('checklist', 'items', 'employeeId', 'inspectionDate', 'reason', 'notes', 'questions', 'error', 'employees')
    + ['title' => $id ? 'Conferência de equipamentos' : 'Nova conferência']);
