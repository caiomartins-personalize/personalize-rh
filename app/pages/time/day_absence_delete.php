<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$employeeId = (int)($_POST['employee_id'] ?? 0);
$filterMode = $_POST['filter_mode'] ?? 'competence';
$competence = $_POST['competence'] ?? substr(($_POST['start_date'] ?? date('Y-m-01')), 0, 7);
$start = $_POST['start_date'] ?? date('Y-m-01');
$end = $_POST['end_date'] ?? date('Y-m-t');

if ($id) {
    $stmt = db()->prepare('SELECT employee_id, absence_date FROM time_day_absences WHERE id = ?');
    $stmt->execute([$id]);
    $absence = $stmt->fetch();
    if ($absence && time_bank_date_is_closed((int)$absence['employee_id'], $absence['absence_date'])) {
        set_flash('Esta competÃªncia estÃ¡ fechada para o funcionÃ¡rio. Reabra o mÃªs antes de remover o abono.');
        redirect('time_report', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => substr($absence['absence_date'], 0, 7)]);
    }
    db()->prepare('DELETE FROM time_day_absences WHERE id = ?')->execute([$id]);
}

redirect('time_report', ['employee_id' => $employeeId, 'filter_mode' => $filterMode, 'competence' => $competence, 'start_date' => $start, 'end_date' => $end]);
