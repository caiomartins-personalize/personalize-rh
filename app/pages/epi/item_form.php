<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemType = in_array($_POST['item_type'] ?? 'epi', ['epi', 'epc', 'equipamento_individual'], true) ? $_POST['item_type'] : 'epi';
    $name = trim($_POST['name'] ?? '');
    $ca = trim($_POST['ca'] ?? '');
    $size = trim($_POST['size_option'] ?? '');
    $validity = $_POST['validity_months'] !== '' ? (int)$_POST['validity_months'] : null;
    $notes = trim($_POST['notes'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;

    $stmt = db()->prepare('SELECT id FROM epi_items WHERE name = ? AND item_type = ? AND COALESCE(ca, "") = ? AND COALESCE(size_option, "") = ? AND id <> ? LIMIT 1');
    $stmt->execute([$name, $itemType, $ca, $size, $id ?: 0]);
    if ($stmt->fetch()) {
        set_flash('Já existe um item de ficha cadastrado com este nome, tipo, CA e tamanho.');
        redirect('epi_item_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        db()->prepare('UPDATE epi_items SET name = ?, item_type = ?, ca = ?, validity_months = ?, size_option = ?, notes = ?, active = ? WHERE id = ?')
            ->execute([$name, $itemType, $ca, $validity, $size, $notes, $active, $id]);
    } else {
        db()->prepare('INSERT INTO epi_items (name, item_type, ca, validity_months, size_option, notes, active) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$name, $itemType, $ca, $validity, $size, $notes, $active]);
    }

    redirect('epi_items');
}

$item = ['id' => 0, 'name' => '', 'item_type' => 'epi', 'ca' => '', 'validity_months' => '', 'size_option' => '', 'notes' => '', 'active' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM epi_items WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch() ?: $item;
}

render('epi/item_form.php', [
    'title' => $id ? 'Editar item de ficha' : 'Novo item de ficha',
    'item' => $item,
]);
