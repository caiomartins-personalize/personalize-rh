<?php

require_manage();
$stmt = db()->prepare('SELECT * FROM equipment_checklists WHERE id = ?');
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$checklist = $stmt->fetch();
if (!$checklist) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}
$items = json_decode($checklist['items'], true, 512, JSON_THROW_ON_ERROR);
$blank = ($_GET['blank'] ?? '') === '1';
render('epi/checklist_print.php', compact('checklist', 'items', 'blank') + ['title' => 'Imprimir conferência']);
