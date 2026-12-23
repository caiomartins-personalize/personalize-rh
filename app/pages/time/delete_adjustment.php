<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    $stmt = db()->prepare('SELECT employee_id, adjustment_date FROM time_bank_adjustments WHERE id = ?');
    $stmt->execute([$id]);
    $adjustment = $stmt->fetch();
    if ($adjustment && time_bank_date_is_closed((int)$adjustment['employee_id'], $adjustment['adjustment_date'])) {
        set_flash('Esta competÃªncia estÃ¡ fechada para o funcionÃ¡rio. Reabra o mÃªs antes de remover um ajuste.');
        redirect('time_bank', ['employee_id' => $adjustment['employee_id'], 'filter_mode' => 'competence', 'competence' => substr($adjustment['adjustment_date'], 0, 7)]);
    }
    db()->prepare('DELETE FROM time_bank_adjustments WHERE id = ?')->execute([$id]);
}

redirect('time_bank', [
    'employee_id' => $_POST['employee_id'] ?? '',
    'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
    'end_date' => $_POST['end_date'] ?? date('Y-m-t'),
]);
