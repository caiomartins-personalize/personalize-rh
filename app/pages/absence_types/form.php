<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;

    if ($name !== '') {
        $stmt = db()->prepare('SELECT id FROM absence_types WHERE name = ? AND id <> ? LIMIT 1');
        $stmt->execute([$name, $id ?: 0]);
        if ($stmt->fetch()) {
            set_flash('Já existe um tipo de abono cadastrado com este nome.');
            redirect('absence_type_form', $id ? ['id' => $id] : []);
        }

        if ($id) {
            db()->prepare('UPDATE absence_types SET name = ?, active = ?, description = ? WHERE id = ?')->execute([$name, $active, $description, $id]);
        } else {
            db()->prepare('INSERT INTO absence_types (name, active, description) VALUES (?, ?, ?)')->execute([$name, $active, $description]);
        }
    }

    redirect('absence_types');
}

$type = ['id' => 0, 'name' => '', 'active' => 1, 'description' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM absence_types WHERE id = ?');
    $stmt->execute([$id]);
    $type = $stmt->fetch() ?: $type;
}

render('absence_types/form.php', [
    'title' => $id ? 'Editar tipo de abono' : 'Novo tipo de abono',
    'type' => $type,
]);
