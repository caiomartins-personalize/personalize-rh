<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    $stmt = db()->prepare("SELECT employee_id, entry_date FROM point_entries WHERE import_id = ?");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $entry) {
        if ($entry['employee_id'] && time_bank_date_is_closed((int)$entry['employee_id'], $entry['entry_date'])) {
            set_flash('Esta importaÃ§Ã£o possui batidas em uma competÃªncia fechada. Reabra os meses envolvidos antes de apagar a importaÃ§Ã£o.');
            redirect('time_import');
        }
    }
    db()->prepare('DELETE FROM point_entries WHERE import_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM point_imports WHERE id = ?')->execute([$id]);
}

redirect('time_import');
