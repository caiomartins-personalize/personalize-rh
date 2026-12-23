<?php
require_manage();
verify_csrf();
db()->prepare('DELETE FROM epi_items WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
redirect('epi_items');
