<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT event_date FROM calendar_events WHERE id = ?');
$stmt->execute([$id]);
$eventDate = $stmt->fetchColumn();
$competence = $eventDate ? substr((string)$eventDate, 0, 7) : null;
if ($competence && time_bank_any_employee_closed($competence)) {
    set_flash('Existem fechamentos individuais em ' . month_br($competence) . '. Reabra os meses dos funcionários afetados antes de excluir esta data do calendário.');
} else {
    db()->prepare('DELETE FROM calendar_events WHERE id = ?')->execute([$id]);
}
redirect('calendar');
