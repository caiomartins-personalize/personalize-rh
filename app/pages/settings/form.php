<?php

require_manage();
verify_csrf();

$type = ($_GET['type'] ?? $_POST['type'] ?? 'department') === 'job' ? 'job' : 'department';
$table = $type === 'job' ? 'jobs' : 'departments';
$label = $type === 'job' ? 'cargo' : 'setor';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $params = ['type' => $type] + ($id ? ['id' => $id] : []);

    if ($name === '') {
        set_flash('Informe o nome para salvar este cadastro.');
        redirect('setting_form', $params);
    }

    $stmt = db()->prepare("SELECT id FROM $table WHERE name = ? AND id <> ? LIMIT 1");
    $stmt->execute([$name, $id ?: 0]);
    if ($stmt->fetch()) {
        set_flash('Já existe um ' . $label . ' cadastrado com este nome.');
        redirect('setting_form', $params);
    }

    if ($id) {
        db()->prepare("UPDATE $table SET name = ?, description = ? WHERE id = ?")->execute([$name, $description, $id]);
    } else {
        db()->prepare("INSERT INTO $table (name, description) VALUES (?, ?)")->execute([$name, $description]);
    }

    redirect('settings');
}

$item = ['id' => 0, 'name' => '', 'description' => ''];
if ($id) {
    $stmt = db()->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch() ?: $item;
}

render('settings/form.php', [
    'title' => $id ? 'Editar ' . $label : 'Novo ' . $label,
    'type' => $type,
    'label' => $label,
    'item' => $item,
]);
