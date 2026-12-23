<?php
require_manage(); verify_csrf();
db()->prepare('DELETE FROM warnings WHERE id=?')->execute([(int)($_POST['id']??0)]);
redirect('warnings');
