<?php

require_manage();

render('settings/index.php', [
    'title' => 'Cargos e setores',
    'departments' => db()->query('SELECT * FROM departments ORDER BY name')->fetchAll(),
    'jobs' => db()->query('SELECT * FROM jobs ORDER BY name')->fetchAll(),
]);
