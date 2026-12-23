<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if (!$employeeId || $title === '' || $type === '') {
        set_flash('Preencha funcionário, título e tipo do documento.');
        redirect('document_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        $stmt = db()->prepare('SELECT * FROM employee_documents WHERE id = ?');
        $stmt->execute([$id]);
        $doc = $stmt->fetch();
        if (!$doc) {
            redirect('documents');
        }

        $originalName = $doc['file_name'];
        $storedName = $doc['stored_name'];
        if (!empty($_FILES['document']['tmp_name'])) {
            if (!is_dir(UPLOAD_PATH)) {
                mkdir(UPLOAD_PATH, 0755, true);
            }

            $originalName = basename($_FILES['document']['name']);
            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $storedName = bin2hex(random_bytes(16)) . ($ext ? '.' . strtolower($ext) : '');
            move_uploaded_file($_FILES['document']['tmp_name'], UPLOAD_PATH . '/' . $storedName);

            $oldPath = UPLOAD_PATH . '/' . $doc['stored_name'];
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        db()->prepare('UPDATE employee_documents SET employee_id=?, title=?, type=?, file_name=?, stored_name=?, notes=? WHERE id=?')
            ->execute([$employeeId, $title, $type, $originalName, $storedName, $notes, $id]);
    } else {
        if (empty($_FILES['document']['tmp_name'])) {
            set_flash('Selecione o arquivo do documento.');
            redirect('document_form', ['employee_id' => $employeeId]);
        }

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        $originalName = basename($_FILES['document']['name']);
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $storedName = bin2hex(random_bytes(16)) . ($ext ? '.' . strtolower($ext) : '');
        move_uploaded_file($_FILES['document']['tmp_name'], UPLOAD_PATH . '/' . $storedName);

        db()->prepare('INSERT INTO employee_documents (employee_id, uploaded_by, title, type, file_name, stored_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$employeeId, current_user()['id'], $title, $type, $originalName, $storedName, $notes]);
    }

    redirect('documents', ['employee_id' => $employeeId]);
}

$document = ['id' => 0, 'employee_id' => (int)($_GET['employee_id'] ?? 0), 'title' => '', 'type' => 'Contrato', 'notes' => '', 'file_name' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM employee_documents WHERE id = ?');
    $stmt->execute([$id]);
    $document = $stmt->fetch() ?: $document;
}

$employees = db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll();
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$document['employee_id']) {
        $selectedEmployee = $employee;
        break;
    }
}

render('documents/form.php', [
    'title' => $id ? 'Editar documento' : 'Novo documento',
    'document' => $document,
    'employees' => $employees,
    'selectedEmployee' => $selectedEmployee,
]);
