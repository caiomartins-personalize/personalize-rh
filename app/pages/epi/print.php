<?php

require_manage();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT d.*, e.full_name, e.cpf, j.name AS job FROM epi_deliveries d JOIN employees e ON e.id=d.employee_id LEFT JOIN jobs j ON j.id=e.job_id WHERE d.id=?');
$stmt->execute([$id]);
$delivery = $stmt->fetch();
if (!$delivery) { http_response_code(404); exit('Entrega não encontrada.'); }
$stmt = db()->prepare('SELECT * FROM epi_delivery_lines WHERE delivery_id=?');
$stmt->execute([$id]);
$lines = $stmt->fetchAll();
render('epi/print.php', ['title'=>'Termo de ' . ficha_type_short_label($delivery['sheet_type'] ?? 'epi'), 'delivery'=>$delivery, 'lines'=>$lines]);
