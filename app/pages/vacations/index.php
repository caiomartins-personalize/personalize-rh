<?php

require_manage();

$year = (int)($_GET['year'] ?? date('Y'));
$employeeId = (int)($_GET['employee_id'] ?? 0);
$upcoming = ($_GET['view'] ?? '') === 'upcoming';
$today = date('Y-m-d');
$upcomingEnd = (new DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');
$sql = "SELECT v.*, e.full_name FROM vacations v JOIN employees e ON e.id = v.employee_id WHERE ";
$sql .= $upcoming ? "v.status IN ('programada','aprovada') AND v.start_date BETWEEN ? AND ?" : "(YEAR(v.start_date) = ? OR YEAR(v.end_date) = ?)";
$params = $upcoming ? [$today, $upcomingEnd] : [$year, $year];
if ($employeeId) {
    $sql .= ' AND v.employee_id = ?';
    $params[] = $employeeId;
}
$stmt = db()->prepare($sql . ' ORDER BY v.start_date');
$stmt->execute($params);
$vacations = $stmt->fetchAll();

$colors = ['#004b9b', '#f7c600', '#16703b', '#8a3ffc', '#d64545', '#007c89', '#c05a00'];
$employeeColors = [];
foreach ($vacations as $vacation) {
    $employeeColors[$vacation['employee_id']] ??= $colors[count($employeeColors) % count($colors)];
}

render('vacations/index.php', [
    'title' => 'Controle de Férias',
    'year' => $year,
    'employeeId' => $employeeId,
    'upcoming' => $upcoming,
    'upcomingEnd' => $upcomingEnd,
    'vacations' => $vacations,
    'employeeColors' => $employeeColors,
]);
