<section class="panel report-panel">
  <form method="get" class="inline-form">
    <input type="hidden" name="page" value="reports">
    <select name="type" aria-label="Tipo de relatório">
      <option value="employees" <?= selected($type, 'employees') ?>>Funcionários</option>
      <option value="occurrences" <?= selected($type, 'occurrences') ?>>Ocorrências</option>
      <option value="payslips" <?= selected($type, 'payslips') ?>>Holerites</option>
    </select>
    <button class="button">Visualizar</button>
    <a class="button primary" href="<?= url('reports', ['type' => $type, 'format' => 'csv']) ?>">Exportar Excel/CSV</a>
    <button class="button" type="button" onclick="window.print()">Gerar PDF</button>
  </form>
</section>
<section class="panel table-wrap">
  <?php if ($type === 'employees'): ?>
    <?php $rows = db()->query("SELECT e.full_name, e.cpf, j.name job, d.name department, e.status FROM employees e LEFT JOIN jobs j ON j.id=e.job_id LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.full_name")->fetchAll(); ?>
    <table><thead><tr><th>Nome</th><th>CPF</th><th>Cargo</th><th>Setor</th><th>Status</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><?= e($row['full_name']) ?></td><td><?= e($row['cpf']) ?></td><td><?= e($row['job'] ?? '-') ?></td><td><?= e($row['department'] ?? '-') ?></td><td><?= e(display_text($row['status'])) ?></td></tr><?php endforeach; ?></tbody></table>
  <?php elseif ($type === 'occurrences'): ?>
    <?php $rows = db()->query("SELECT e.full_name, j.name job, o.type, o.start_date, o.end_date, o.title, o.status FROM occurrences o JOIN employees e ON e.id=o.employee_id LEFT JOIN jobs j ON j.id=e.job_id ORDER BY o.start_date DESC")->fetchAll(); ?>
    <table><thead><tr><th>Funcionário</th><th>Cargo</th><th>Tipo</th><th>Início</th><th>Fim</th><th>Título</th><th>Status</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><?= e($row['full_name']) ?></td><td><?= e($row['job'] ?? '-') ?></td><td><?= e(occurrence_type_label($row['type'])) ?></td><td><?= date_br($row['start_date']) ?></td><td><?= date_br($row['end_date']) ?></td><td><?= e($row['title']) ?></td><td><?= e(display_text($row['status'])) ?></td></tr><?php endforeach; ?></tbody></table>
  <?php else: ?>
    <?php $rows = db()->query("SELECT p.competence, e.full_name, j.name job, p.created_at FROM payslips p JOIN employees e ON e.id=p.employee_id LEFT JOIN jobs j ON j.id=e.job_id ORDER BY p.competence DESC")->fetchAll(); ?>
    <table><thead><tr><th>Competência</th><th>Funcionário</th><th>Cargo</th><th>Criado em</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><?= month_br($row['competence']) ?></td><td><?= e($row['full_name']) ?></td><td><?= e($row['job'] ?? '-') ?></td><td><?= date_br($row['created_at']) ?></td></tr><?php endforeach; ?></tbody></table>
  <?php endif; ?>
  <?php if (!$rows): ?><p>Nenhum registro encontrado para este relatório.</p><?php endif; ?>
</section>
