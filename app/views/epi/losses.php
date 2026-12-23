<section class="panel smart-filter-panel">
  <div class="panel-head">
    <h2>Período e filtros</h2>
    <a class="button primary" href="<?= e(url('equipment_losses', ['month' => $month, 'employee_id' => $employeeId, 'sheet_type' => $sheetType, 'format' => 'csv'])) ?>">Exportar CSV</a>
  </div>
  <form method="get" class="smart-filter-form">
    <input type="hidden" name="page" value="equipment_losses">
    <label>Mês da entrega<input type="month" name="month" value="<?= e($month) ?>" required></label>
    <div class="filter-block">
      <label for="loss-employee">Funcionário</label>
      <div class="smart-combobox" data-combobox>
        <input type="hidden" name="employee_id" value="<?= $employeeId ?: '' ?>" data-combobox-value>
        <?php $names = array_column($employees, 'full_name', 'id'); ?>
        <input id="loss-employee" value="<?= e($names[$employeeId] ?? '') ?>" placeholder="Todos os funcionários" autocomplete="off" data-combobox-input>
        <div class="smart-combobox-list hidden" data-combobox-list>
          <?php foreach ($employees as $employee): ?>
            <button type="button" class="smart-combobox-option" data-combobox-option data-value="<?= (int)$employee['id'] ?>"
              data-label="<?= e($employee['full_name']) ?>" data-search="<?= e($employee['full_name'] . ' ' . $employee['employee_code']) ?>">
              <strong><?= e($employee['full_name']) ?></strong><span><?= e(display_text($employee['status'])) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <label>Tipo
      <select name="sheet_type">
        <option value="">Todos</option>
        <?php foreach ($types as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= selected($sheetType, $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="filter-actions">
      <button class="button primary">Filtrar</button>
      <?php if ($employeeId || $sheetType || $month !== date('Y-m')): ?><a class="button" href="<?= e(url('equipment_losses')) ?>">Limpar</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>Perdas confirmadas</h2>
    <span class="filter-pill"><?= $confirmedTotal ?> un. confirmadas</span>
  </div>
  <?php foreach ($summaries as $summary): ?>
    <details class="loss-person">
      <summary><strong><?= e($summary['name']) ?></strong><span><?= $summary['quantity'] ?> un.</span></summary>
      <?php partial('epi/loss_rows.php', ['rows' => $summary['rows'], 'types' => $types]); ?>
    </details>
  <?php endforeach; ?>
  <?php if (!$summaries): ?><p class="muted">Nenhuma perda confirmada para os filtros selecionados.</p><?php endif; ?>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>A revisar</h2>
    <span class="filter-pill"><?= count($reviewRows) ?> itens fora do total</span>
  </div>
  <?php if ($reviewRows): ?>
    <p class="muted">O motivo de perda consta na entrega antiga. Abra a entrega para confirmar quais itens e quantidades foram perdidos.</p>
    <?php partial('epi/loss_rows.php', ['rows' => $reviewRows, 'types' => $types]); ?>
  <?php else: ?>
    <p class="muted">Nenhum item pendente de revisão para os filtros selecionados.</p>
  <?php endif; ?>
</section>
