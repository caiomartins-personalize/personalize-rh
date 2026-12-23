<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    if ($id === 1 || schedule_used_by_legacy_employee(db(), $id)) {
        set_flash('Esta jornada é usada como padrão ou no histórico e não pode ser excluída.');
        redirect('schedules');
    }
    db()->prepare('UPDATE employees SET schedule_id = NULL WHERE schedule_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM work_schedules WHERE id = ?')->execute([$id]);
}

redirect('schedules');
