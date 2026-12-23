<?php $completed = ($checklist['status'] ?? '') === 'concluido'; ?>
<form method="post" class="panel checklist-form">
  <?= csrf_field() ?>
  <?php if ($error): ?><div class="alert danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?php if (!$checklist): ?>
    <div class="form-grid compact">
      <div class="filter-block span-2">
        <label for="checklist-employee">Funcionário</label>
        <div class="smart-combobox" data-combobox>
          <input type="hidden" name="employee_id" value="<?= $employeeId ?: '' ?>" data-combobox-value>
          <?php $names = array_column($employees, 'full_name', 'id'); ?>
          <input id="checklist-employee" value="<?= e($names[$employeeId] ?? '') ?>" placeholder="Digite o nome ou código do funcionário" autocomplete="off" data-combobox-input required>
          <div class="smart-combobox-list hidden" data-combobox-list>
            <?php foreach ($employees as $employee): ?>
              <button type="button" class="smart-combobox-option" data-combobox-option data-value="<?= (int)$employee['id'] ?>"
                data-label="<?= e($employee['full_name']) ?>" data-search="<?= e($employee['full_name'] . ' ' . $employee['employee_code']) ?>">
                <strong><?= e($employee['full_name']) ?></strong><span><?= e($employee['employee_code']) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <label>Data da conferência<input type="date" name="inspection_date" value="<?= e($inspectionDate) ?>" max="<?= date('Y-m-d') ?>" required></label>
      <label>Responsável pela conferência<input value="<?= e(current_user()['name']) ?>" readonly></label>
      <label class="span-2">Motivo da conferência adicional<input name="reason" value="<?= e($reason) ?>" maxlength="255"></label>
    </div>
  <?php else: ?>
    <div class="panel-head">
      <div><h2><?= e($checklist['employee_name']) ?></h2><span><?= e($checklist['job_name']) ?></span></div>
      <span class="status"><?= $completed ? 'Concluída' : 'Pendente' ?></span>
    </div>
    <dl class="record-details">
      <div><dt>Data da conferência</dt><dd><?= e(date_br($checklist['inspection_date'])) ?></dd></div>
      <div><dt>Responsável</dt><dd><?= e($checklist['responsible_name']) ?></dd></div>
      <?php if ($checklist['reason']): ?><div><dt>Motivo adicional</dt><dd><?= e($checklist['reason']) ?></dd></div><?php endif; ?>
    </dl>
    <?php foreach ($items as $position => $item): ?>
      <fieldset class="checklist-item" <?= $completed ? 'disabled' : '' ?>>
        <legend><?= e($item['name']) ?></legend>
        <p><?= e(ficha_type_label($item['type'])) ?> · <?= (int)$item['quantity'] ?> un. <?php if ($item['review']): ?><span class="filter-pill">A revisar no histórico</span><?php endif; ?></p>
        <div class="checklist-questions">
          <?php foreach ($questions as $key => $label): ?>
            <label><?= e($label) ?>
              <select name="answers[<?= $position ?>][<?= e($key) ?>]">
                <option value="">Não respondido</option>
                <option value="sim" <?= selected($item[$key] ?? '', 'sim') ?>>Sim</option>
                <option value="nao" <?= selected($item[$key] ?? '', 'nao') ?>>Não</option>
              </select>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endforeach; ?>
    <?php if (!$items): ?><p class="alert info">Nenhum EPI ou equipamento individual encontrado nas entregas até esta data.</p><?php endif; ?>
    <label>Observações gerais<textarea name="notes" maxlength="8000" <?= $completed ? 'readonly' : '' ?>><?= e($notes) ?></textarea></label>
  <?php endif; ?>
  <div class="form-actions">
    <a class="button" href="<?= e(url('equipment_checklists', $checklist ? ['month' => substr($checklist['inspection_date'], 0, 7)] : [])) ?>">Voltar</a>
    <?php if (!$checklist): ?>
      <button class="button" name="action" value="create_print">Gerar e imprimir em branco</button>
      <button class="button primary" name="action" value="create">Preencher online</button>
    <?php else: ?>
      <?php if (!$completed): ?>
        <a class="button" target="_blank" href="<?= e(url('equipment_checklist_print', ['id' => $checklist['id'], 'blank' => 1])) ?>">Imprimir em branco</a>
        <button class="button" name="action" value="save">Salvar pendente</button>
        <button class="button primary" name="action" value="complete">Concluir conferência</button>
      <?php else: ?>
        <a class="button primary" target="_blank" href="<?= e(url('equipment_checklist_print', ['id' => $checklist['id']])) ?>">Imprimir para assinatura</a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</form>
