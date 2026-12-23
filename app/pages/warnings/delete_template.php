<?php
require_manage(); verify_csrf();
db()->prepare('DELETE FROM warning_templates WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
redirect('warning_templates');
