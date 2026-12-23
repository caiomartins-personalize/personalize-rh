<?php

require_manage();

render('absence_types/index.php', [
    'title' => 'Tipos de abono',
    'types' => db()->query('SELECT * FROM absence_types ORDER BY active DESC, name')->fetchAll(),
]);
