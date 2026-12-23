<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    $stmt = db()->prepare('SELECT employee_id, type, start_date, end_date, status FROM occurrences WHERE id = ?');
    $stmt->execute([$id]);
    $occurrence = $stmt->fetch();
    $closedCompetence = $occurrence && occurrence_affects_time_bank($occurrence['type'], $occurrence['status'])
        ? time_bank_closed_competence_in_range((int)$occurrence['employee_id'], $occurrence['start_date'], $occurrence['end_date'] ?: $occurrence['start_date'])
        : null;
    if ($closedCompetence) {
        set_flash('A competência ' . month_br($closedCompetence) . ' está fechada para este funcionário. Reabra o mês antes de excluir esta ocorrência.');
    } else {
        db()->prepare('DELETE FROM occurrences WHERE id = ?')->execute([$id]);
    }
}

redirect('occurrences');
