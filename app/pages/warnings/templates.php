<?php

require_manage();

render('warnings/templates.php', [
    'title' => 'Modelos de advertência',
    'templates' => db()->query('SELECT * FROM warning_templates ORDER BY active DESC, title')->fetchAll(),
]);
