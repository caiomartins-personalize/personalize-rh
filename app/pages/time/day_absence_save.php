<?php

require_manage();
verify_csrf();

$employeeId = (int)($_POST['employee_id'] ?? 0);
$date = $_POST['absence_date'] ?? '';
$typeId = (int)($_POST['absence_type_id'] ?? 0);
$filterMode = $_POST['filter_mode'] ?? 'competence';
$competence = $_POST['competence'] ?? substr(($_POST['start_date'] ?? date('Y-m-01')), 0, 7);
$start = $_POST['start_date'] ?? date('Y-m-01');
$end = $_POST['end_date'] ?? date('Y-m-t');

if ($employeeId && $date && $typeId) {
    if (time_bank_date_is_closed($employeeId, $date)) {
        set_flash('Esta competÃªncia estÃ¡ fechada para o funcionÃ¡rio. Reabra o mÃªs antes de alterar o abono.');
        redirect('time_report', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => substr($date, 0, 7)]);
    }
    $stmt = db()->prepare('INSERT INTO time_day_absences (employee_id, absence_date, absence_type_id, notes, created_by) VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE absence_type_id = VALUES(absence_type_id), notes = VALUES(notes), created_by = VALUES(created_by), created_at = CURRENT_TIMESTAMP');
    $stmt->execute([$employeeId, $date, $typeId, trim($_POST['notes'] ?? ''), current_user()['id']]);
}

redirect('time_report', ['employee_id' => $employeeId, 'filter_mode' => $filterMode, 'competence' => $competence, 'start_date' => $start, 'end_date' => $end]);
