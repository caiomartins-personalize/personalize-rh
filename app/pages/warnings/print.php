<?php
require_manage();
$id=(int)($_GET['id']??0);
$stmt=db()->prepare('SELECT w.*, e.full_name, e.cpf, j.name job, d.name department FROM warnings w JOIN employees e ON e.id=w.employee_id LEFT JOIN jobs j ON j.id=e.job_id LEFT JOIN departments d ON d.id=e.department_id WHERE w.id=?');
$stmt->execute([$id]); $warning=$stmt->fetch();
if(!$warning){http_response_code(404);exit('Advertência não encontrada.');}
render('warnings/print.php',['title'=>'Impressão de Advertência','warning'=>$warning]);
