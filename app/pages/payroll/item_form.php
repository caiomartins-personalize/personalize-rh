<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $kind = $_POST['kind'] ?? 'provento';
    $defaultValue = (float)($_POST['default_value'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;

    $stmt = db()->prepare('SELECT id FROM payroll_items WHERE name = ? AND kind = ? AND id <> ? LIMIT 1');
    $stmt->execute([$name, $kind, $id ?: 0]);
    if ($stmt->fetch()) {
        set_flash('Já existe um item de holerite com este nome e este tipo.');
        redirect('payroll_item_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        db()->prepare('UPDATE payroll_items SET name = ?, kind = ?, default_value = ?, description = ?, active = ? WHERE id = ?')
            ->execute([$name, $kind, $defaultValue, $description, $active, $id]);
    } else {
        db()->prepare('INSERT INTO payroll_items (name, kind, default_value, description, active) VALUES (?, ?, ?, ?, ?)')
            ->execute([$name, $kind, $defaultValue, $description, $active]);
    }

    redirect('payroll_items');
}

$item = ['id' => 0, 'name' => '', 'kind' => 'provento', 'default_value' => '', 'description' => '', 'active' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM payroll_items WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch() ?: $item;
}

render('payroll/item_form.php', [
    'title' => $id ? 'Editar item de holerite' : 'Novo item de holerite',
    'item' => $item,
]);
