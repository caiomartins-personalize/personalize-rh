<?php

require_manage();
verify_csrf();

if (in_array(current_user()['role'], ['diretor','gerente'], true)) {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = db()->prepare('SELECT employee_id, start_date, end_date FROM vacations WHERE id = ?');
    $stmt->execute([$id]);
    $vacation = $stmt->fetch();
    $closedCompetence = $vacation ? time_bank_closed_competence_in_range((int)$vacation['employee_id'], $vacation['start_date'], $vacation['end_date']) : null;
    if ($closedCompetence) {
        set_flash('A competência ' . month_br($closedCompetence) . ' está fechada para este funcionário. Reabra o mês antes de excluir férias.');
    } else {
        db()->prepare('DELETE FROM vacations WHERE id = ?')->execute([$id]);
    }
}

redirect('vacations');
