<section class="panel">
  <div class="panel-head">
    <h2>Conferências registradas</h2>
    <a class="button primary" href="<?= e(url('equipment_checklist', $employeeId ? ['employee_id' => $employeeId] : [])) ?>">Nova conferência</a>
  </div>
  <form method="get" class="smart-filter-form">
    <input type="hidden" name="page" value="equipment_checklists">
    <label>Mês<input name="month" type="month" value="<?= e($month) ?>" required></label>
    <label>Funcionário
      <select name="employee_id">
        <option value="0">Todos</option>
        <?php foreach ($employees as $employee): ?>
          <option value="<?= (int)$employee['id'] ?>" <?= selected($employeeId, $employee['id']) ?>><?= e($employee['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="filter-actions"><button class="button primary">Aplicar filtros</button></div>
  </form>
</section>
<section class="panel table-wrap">
  <table>
    <thead><tr><th>Nº</th><th>Data</th><th>Funcionário</th><th>Responsável</th><th>Motivo adicional</th><th>Situação</th><th>Ações</th></tr></thead>
    <tbody>
      <?php foreach ($checklists as $row): ?>
        <tr>
          <td><?= (int)$row['id'] ?></td>
          <td><?= e(date_br($row['inspection_date'])) ?></td>
          <td><?= e($row['employee_name']) ?><br><small><?= e($row['job_name']) ?></small></td>
          <td><?= e($row['responsible_name']) ?></td>
          <td><?= e($row['reason'] ?? '—') ?></td>
          <td><span class="status"><?= $row['status'] === 'concluido' ? 'Concluída' : 'Pendente' ?></span></td>
          <td><a class="button small info" href="<?= e(url('equipment_checklist', ['id' => $row['id']])) ?>">Abrir</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$checklists): ?><tr><td colspan="7">Nenhuma conferência encontrada neste mês.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
