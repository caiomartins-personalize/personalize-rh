<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');

    $stmt = db()->prepare('SELECT id, name FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $stmt->execute([$email, $id ?: 0]);
    $existing = $stmt->fetch();
    if ($existing) {
        set_flash('Já existe um usuário cadastrado com este e-mail: ' . $existing['name'] . '.');
        redirect('user_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        db()->prepare('UPDATE users SET employee_id=?, name=?, email=?, role=?, active=? WHERE id=?')->execute([
            $_POST['employee_id'] ?: null,
            trim($_POST['name'] ?? ''),
            $email,
            $_POST['role'],
            isset($_POST['active']) ? 1 : 0,
            $id,
        ]);

        if ($password !== '' && strlen($password) >= 8) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        }
    } elseif (strlen($password) >= 8) {
        db()->prepare('INSERT INTO users (employee_id, name, email, password_hash, role, active) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                $_POST['employee_id'] ?: null,
                trim($_POST['name'] ?? ''),
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $_POST['role'],
                isset($_POST['active']) ? 1 : 0,
            ]);
    } else {
        set_flash('A senha inicial precisa ter pelo menos 8 caracteres.');
        redirect('user_form');
    }

    redirect('users');
}

$userRecord = ['id' => 0, 'employee_id' => '', 'name' => '', 'email' => '', 'role' => 'tecnico_administrativo', 'active' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $userRecord = $stmt->fetch() ?: $userRecord;
}

render('users/form.php', [
    'title' => $id ? 'Editar usuário' : 'Novo usuário',
    'userRecord' => $userRecord,
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll(),
]);
