<?php

require_manage();
verify_csrf();

function save_occurrence_attachments(int $occurrenceId): void
{
    if (empty($_FILES['attachments']['name'][0])) {
        return;
    }

    $allowed = ['pdf','doc','docx','xls','xlsx','csv','txt','jpg','jpeg','png','gif','webp'];
    $uploadDir = UPLOAD_PATH . '/occurrences';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    foreach ($_FILES['attachments']['name'] as $index => $name) {
        if (empty($_FILES['attachments']['tmp_name'][$index])) {
            continue;
        }
        $original = basename($name);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            continue;
        }

        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $target = $uploadDir . '/' . $stored;
        if (!move_uploaded_file($_FILES['attachments']['tmp_name'][$index], $target)) {
            continue;
        }

        db()->prepare('INSERT INTO occurrence_attachments (occurrence_id, uploaded_by, file_name, stored_name, file_type, file_size) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                $occurrenceId,
                current_user()['id'],
                $original,
                $stored,
                $_FILES['attachments']['type'][$index] ?? null,
                (int)($_FILES['attachments']['size'][$index] ?? 0),
            ]);
    }
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [(int)$_POST['employee_id'], $_POST['type'], $_POST['start_date'], $_POST['end_date'] ?: null, trim($_POST['title']), trim($_POST['description'] ?? ''), $_POST['status']];
    $closedCompetence = occurrence_affects_time_bank($data[1], $data[6])
        ? time_bank_closed_competence_in_range($data[0], $data[2], $data[3] ?: $data[2])
        : null;
    if ($id) {
        $existingStmt = db()->prepare('SELECT employee_id, type, start_date, end_date, status FROM occurrences WHERE id = ?');
        $existingStmt->execute([$id]);
        $existing = $existingStmt->fetch();
        if ($existing && occurrence_affects_time_bank($existing['type'], $existing['status'])) {
            $closedCompetence = $closedCompetence ?: time_bank_closed_competence_in_range((int)$existing['employee_id'], $existing['start_date'], $existing['end_date'] ?: $existing['start_date']);
        }
    }
    if ($closedCompetence) {
        set_flash('A competência ' . month_br($closedCompetence) . ' está fechada para este funcionário. Reabra o mês antes de alterar uma ocorrência que afeta o ponto.');
        redirect('occurrence_form', $id ? ['id' => $id] : []);
    }
    if ($id) {
        db()->prepare('UPDATE occurrences SET employee_id=?, type=?, start_date=?, end_date=?, title=?, description=?, status=? WHERE id=?')->execute([...$data, $id]);
    } else {
        db()->prepare('INSERT INTO occurrences (employee_id, type, start_date, end_date, title, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute($data);
        $id = (int)db()->lastInsertId();
    }
    save_occurrence_attachments($id);
    redirect('occurrences');
}

$occurrence = ['id'=>0,'employee_id'=>'','type'=>'falta','start_date'=>'','end_date'=>'','title'=>'','description'=>'','status'=>'aberto'];
$attachments = [];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM occurrences WHERE id=?');
    $stmt->execute([$id]);
    $occurrence = $stmt->fetch() ?: $occurrence;

    $stmt = db()->prepare('SELECT * FROM occurrence_attachments WHERE occurrence_id = ? ORDER BY created_at DESC');
    $stmt->execute([$id]);
    $attachments = $stmt->fetchAll();
}

render('occurrences/form.php', [
    'title' => $id ? 'Editar ocorrência' : 'Nova ocorrência',
    'occurrence' => $occurrence,
    'attachments' => $attachments,
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll(),
]);
