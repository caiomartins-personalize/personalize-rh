<?php
require_manage();
verify_csrf();
$id = (int)($_POST['id'] ?? 0);
if (equipment_delivery_has_links(db(), $id)) {
    set_flash('Esta entrega faz parte de uma substituição vinculada e precisa ser preservada no histórico.');
} else {
    db()->prepare('DELETE FROM epi_deliveries WHERE id = ?')->execute([$id]);
}
$sheetType = in_array($_POST['sheet_type'] ?? 'epi', ['epi', 'epc', 'equipamento_individual'], true) ? $_POST['sheet_type'] : 'epi';
redirect('epi_deliveries', ['sheet_type' => $sheetType]);
