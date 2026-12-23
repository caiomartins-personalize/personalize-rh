<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    db()->prepare('UPDATE employee_documents SET title=?, type=?, notes=? WHERE id=?')->execute([
        trim($_POST['title']),
        trim($_POST['type']),
        trim($_POST['notes'] ?? ''),
        $id,
    ]);
    redirect('documents', ['employee_id' => $_POST['employee_id'] ?? '']);
}

$stmt = db()->prepare('SELECT * FROM employee_documents WHERE id = ?');
$stmt->execute([$id]);
$doc = $stmt->fetch();
if (!$doc) {
    redirect('documents');
}

render('documents/edit.php', [
    'title' => 'Editar documento',
    'doc' => $doc,
]);
