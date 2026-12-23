<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    $stmt = db()->prepare('SELECT employee_id, entry_date, source FROM point_entries WHERE id = ?');
    $stmt->execute([$id]);
    $entry = $stmt->fetch();
    if ($entry && time_bank_date_is_closed((int)$entry['employee_id'], $entry['entry_date'])) {
        set_flash('Esta competÃªncia estÃ¡ fechada para o funcionÃ¡rio. Reabra o mÃªs antes de remover uma batida.');
        redirect('time_entries');
    }
    if ($entry && ($entry['source'] ?? 'importado') === 'importado' && !is_time_bank_manager()) {
        set_flash('Somente Diretor ou Gerente pode excluir uma batida importada.');
        redirect('time_entries');
    }
    db()->prepare('DELETE FROM point_entries WHERE id = ?')->execute([$id]);
}

redirect('time_entries');
