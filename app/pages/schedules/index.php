<?php

require_manage();

$schedules = db()->query('SELECT * FROM work_schedules ORDER BY name')->fetchAll();

render('schedules/index.php', [
    'title' => 'Jornadas',
    'schedules' => $schedules,
]);
