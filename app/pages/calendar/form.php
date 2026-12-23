<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['event_date'] ?? '',
        trim($_POST['title'] ?? ''),
        $_POST['type'] ?? 'feriado',
        trim($_POST['notes'] ?? ''),
    ];

    $closedCompetence = substr($data[0], 0, 7);
    if (time_bank_any_employee_closed($closedCompetence)) {
        set_flash('Existem fechamentos individuais em ' . month_br($closedCompetence) . '. Reabra os meses dos funcionários afetados antes de alterar o calendário.');
        redirect('calendar_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        $existingStmt = db()->prepare('SELECT event_date FROM calendar_events WHERE id = ?');
        $existingStmt->execute([$id]);
        $existingDate = $existingStmt->fetchColumn();
        $existingCompetence = $existingDate ? substr((string)$existingDate, 0, 7) : null;
        if ($existingCompetence && time_bank_any_employee_closed($existingCompetence)) {
            set_flash('Existem fechamentos individuais em ' . month_br($existingCompetence) . '. Reabra os meses dos funcionários afetados antes de alterar o calendário.');
            redirect('calendar_form', ['id' => $id]);
        }
    }

    $stmt = db()->prepare('SELECT id FROM calendar_events WHERE event_date = ? AND type = ? AND id <> ? LIMIT 1');
    $stmt->execute([$data[0], $data[2], $id ?: 0]);
    if ($stmt->fetch()) {
        set_flash('Já existe um evento deste tipo cadastrado para esta data.');
        redirect('calendar_form', $id ? ['id' => $id] : []);
    }

    if ($id) {
        db()->prepare('UPDATE calendar_events SET event_date = ?, title = ?, type = ?, notes = ? WHERE id = ?')->execute([...$data, $id]);
    } else {
        db()->prepare('INSERT INTO calendar_events (event_date, title, type, notes) VALUES (?, ?, ?, ?)')->execute($data);
    }

    redirect('calendar');
}

$event = ['id' => 0, 'event_date' => date('Y-m-d'), 'title' => '', 'type' => 'feriado', 'notes' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM calendar_events WHERE id = ?');
    $stmt->execute([$id]);
    $event = $stmt->fetch() ?: $event;
}

render('calendar/form.php', [
    'title' => $id ? 'Editar data do calendário' : 'Nova data do calendário',
    'event' => $event,
]);
