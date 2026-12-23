<?php

require_manage();

$type = $_GET['type'] ?? 'employees';
$format = $_GET['format'] ?? 'html';

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio-' . $type . '.csv"');
    $out = fopen('php://output', 'w');
    if ($type === 'employees') {
        fputcsv($out, ['Nome', 'CPF', 'Cargo', 'Setor', 'Status'], ';');
        $rows = db()->query("SELECT e.full_name, e.cpf, j.name job, d.name department, e.status FROM employees e LEFT JOIN jobs j ON j.id=e.job_id LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.full_name")->fetchAll();
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
    } elseif ($type === 'occurrences') {
        fputcsv($out, ['Funcionário', 'Cargo', 'Tipo', 'Início', 'Fim', 'Título', 'Status'], ';');
        $rows = db()->query("SELECT e.full_name, j.name job, o.type, o.start_date, o.end_date, o.title, o.status FROM occurrences o JOIN employees e ON e.id=o.employee_id LEFT JOIN jobs j ON j.id=e.job_id ORDER BY o.start_date DESC")->fetchAll();
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
    } else {
        fputcsv($out, ['Competência', 'Funcionário', 'Cargo', 'Criado em'], ';');
        $rows = db()->query("SELECT p.competence, e.full_name, j.name job, p.created_at FROM payslips p JOIN employees e ON e.id=p.employee_id LEFT JOIN jobs j ON j.id=e.job_id ORDER BY p.competence DESC")->fetchAll();
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
    }
    exit;
}

render('reports/index.php', [
    'title' => 'Relatórios',
    'type' => $type,
]);
