<?php

require_manage();

render('payroll/items.php', [
    'title' => 'Itens de holerite',
    'items' => db()->query('SELECT * FROM payroll_items ORDER BY active DESC, kind DESC, name')->fetchAll(),
]);
