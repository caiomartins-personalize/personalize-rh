<?php

$title = 'Painel inicial';
if (!can_manage()) {
    render('dashboard.php', compact('title'));
    return;
}

$pdo = db();
$count = static fn(string $sql): int => (int)$pdo->query($sql)->fetchColumn();
$period = new DateTimeImmutable('first day of last month');
$competence = $period->format('Y-m');
$start = $period->format('Y-m-01');
$end = $period->format('Y-m-t');
$pointPending = 0;
foreach ($pdo->query("SELECT id FROM employees WHERE status IN ('ativo','afastado')")->fetchAll(PDO::FETCH_COLUMN) as $employeeId) {
    if (!time_bank_is_closed((int)$employeeId, $competence)
        && time_bank_closing_issues(calculate_time_bank((int)$employeeId, $start, $end))) {
        $pointPending++;
    }
}

$today = date('Y-m-d');
$vacationEnd = (new DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');
$query = $pdo->prepare("SELECT COUNT(*) FROM vacations WHERE status IN ('programada','aprovada') AND start_date BETWEEN ? AND ?");
$query->execute([$today, $vacationEnd]);
$vacations = (int)$query->fetchColumn();
$query = $pdo->prepare('SELECT COUNT(*) ' . expiring_equipment_sql());
$query->execute(['epi']);
$expiring = (int)$query->fetchColumn();

$tasks = [
    ['label' => 'Pendências de ponto', 'total' => $pointPending, 'detail' => month_br($competence) . ' · funcionários',
        'href' => url('time_bank', ['competence' => $competence, 'view' => 'pending'])],
    ['label' => 'Férias próximas', 'total' => $vacations, 'detail' => 'Programadas ou aprovadas · próximos 30 dias',
        'href' => url('vacations', ['year' => (int)date('Y'), 'view' => 'upcoming'])],
    ['label' => 'EPI vencido ou a vencer', 'total' => $expiring, 'detail' => 'Vencidos e próximos 30 dias',
        'href' => url('epi_deliveries', ['sheet_type' => 'epi', 'view' => 'expiring'])],
];
$totals = [
    'Funcionários' => $count('SELECT COUNT(*) FROM employees'),
    'Ativos' => $count("SELECT COUNT(*) FROM employees WHERE status = 'ativo'"),
    'Ocorrências abertas' => $count("SELECT COUNT(*) FROM occurrences WHERE status = 'aberto'"),
    'Holerites' => $count('SELECT COUNT(*) FROM payslips'),
];
render('dashboard.php', compact('title', 'tasks', 'totals'));
