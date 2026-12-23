<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM point_entries WHERE id = ?');
$stmt->execute([$id]);
$entry = $stmt->fetch();
if (!$entry) {
    redirect('time_entries');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetEmployeeId = (int)($_POST['employee_id'] ?? 0);
    $targetDate = $_POST['entry_date'] ?? '';
    if (time_bank_date_is_closed((int)$entry['employee_id'], $entry['entry_date']) || time_bank_date_is_closed($targetEmployeeId, $targetDate)) {
        set_flash('A competÃªncia desta batida estÃ¡ fechada. Reabra o mÃªs antes de editar.');
        redirect('time_entries');
    }
    if (($entry['source'] ?? 'importado') === 'importado' && !is_time_bank_manager()) {
        set_flash('Somente Diretor ou Gerente pode corrigir uma batida importada.');
        redirect('time_entries');
    }
    db()->prepare('UPDATE point_entries SET employee_id=?, entry_date=?, entry_time=?, direction=?, raw_line=?, source=? WHERE id=?')->execute([
        $_POST['employee_id'] ?: null,
        $_POST['entry_date'],
        $_POST['entry_time'] ?: null,
        trim($_POST['direction'] ?? ''),
        trim($_POST['raw_line'] ?? ''),
        'corrigido',
        $id,
    ]);
    redirect('time_entries');
}

render('time/edit_entry.php', [
    'title' => 'Editar registro de ponto',
    'entry' => $entry,
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll(),
]);
