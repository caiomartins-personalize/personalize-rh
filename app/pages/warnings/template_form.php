<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;

    $stmt = db()->prepare('SELECT id FROM warning_templates WHERE title = ? AND id <> ? LIMIT 1');
    $stmt->execute([$title, $id ?: 0]);
    if ($stmt->fetch()) {
        set_flash('Já existe um modelo de advertência cadastrado com este título.');
        redirect('warning_template_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        db()->prepare('UPDATE warning_templates SET title = ?, body = ?, active = ? WHERE id = ?')->execute([$title, $body, $active, $id]);
    } else {
        db()->prepare('INSERT INTO warning_templates (title, body, active) VALUES (?, ?, ?)')->execute([$title, $body, $active]);
    }

    redirect('warning_templates');
}

$template = ['id' => 0, 'title' => '', 'body' => '', 'active' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM warning_templates WHERE id = ?');
    $stmt->execute([$id]);
    $template = $stmt->fetch() ?: $template;
}

render('warnings/template_form.php', [
    'title' => $id ? 'Editar modelo de advertência' : 'Novo modelo de advertência',
    'template' => $template,
]);
