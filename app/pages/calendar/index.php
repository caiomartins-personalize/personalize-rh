<?php

require_manage();

render('calendar/index.php', [
    'title' => 'Calendário',
    'events' => db()->query('SELECT * FROM calendar_events ORDER BY event_date DESC, title')->fetchAll(),
]);
