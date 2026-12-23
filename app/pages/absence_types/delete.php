<?php

require_manage();
verify_csrf();

db()->prepare('DELETE FROM absence_types WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
redirect('absence_types');
