<?php

require_manage();

render('users/index.php', [
    'title' => 'Usuários e permissões',
    'users' => db()->query('SELECT u.*, e.full_name FROM users u LEFT JOIN employees e ON e.id = u.employee_id ORDER BY u.name')->fetchAll(),
]);
