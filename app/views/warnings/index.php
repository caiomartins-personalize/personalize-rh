<?php $hasFilters = $employeeId > 0 || $status !== ''; ?>

<section class="panel smart-filter-panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Filtrar advertências</h2>
    </div>
    <a class="button primary" href="<?= url('warning_form') ?>">Nova advertência</a>
  </div>

  <form method="get" class="smart-filter-form">
    <input type="hidden" name="page" value="warnings">

    <div class="filter-block span-2">
      <label>Funcionário</label>
      <div class="smart-combobox" data-combobox>
        <input type="hidden" name="employee_id" value="<?= e($employeeId ?: '') ?>" data-combobox-value>
        <input
          type="text"
          value="<?= e($selectedEmployee['full_name'] ?? '') ?>"
          placeholder="Digite o nome, CPF ou código do funcionário"
          autocomplete="off"
          data-combobox-input
        >
        <div class="smart-combobox-list hidden" data-combobox-list>
          <?php foreach ($employees as $employee): ?>
            <button
              class="smart-combobox-option"
              type="button"
              data-combobox-option
              data-value="<?= (int)$employee['id'] ?>"
              data-label="<?= e($employee['full_name']) ?>"
              data-search="<?= e(strtolower(trim($employee['full_name'] . ' ' . ($employee['cpf'] ?? '') . ' ' . ($employee['employee_code'] ?? '')))) ?>"
            >
              <strong><?= e($employee['full_name']) ?></strong>
              <span><?= e(($employee['employee_code'] ?: '--') . ' â€¢ ' . ($employee['cpf'] ?: 'Sem CPF')) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <label>Status
      <select name="status">
        <option value="">Todos</option>
        <option value="rascunho" <?= selected($status, 'rascunho') ?>>Rascunho</option>
        <option value="emitida" <?= selected($status, 'emitida') ?>>Emitida</option>
        <option value="cancelada" <?= selected($status, 'cancelada') ?>>Cancelada</option>
      </select>
    </label>

    <div class="filter-actions filter-actions-inline">
      <button class="button primary" type="submit">Aplicar filtros</button>
      <?php if ($hasFilters): ?><a class="button" href="<?= url('warnings') ?>">Limpar</a><?php endif; ?>
    </div>
  </form>

  <?php if ($hasFilters): ?>
    <div class="directory-meta">
      <strong><?= count($warnings) ?> registro(s)</strong>
      <div class="active-filter-list">
        <?php if ($selectedEmployee): ?><span class="filter-pill">Funcionário: <?= e($selectedEmployee['full_name']) ?></span><?php endif; ?>
        <?php if ($status !== ''): ?><span class="filter-pill">Status: <?= e(display_text($status)) ?></span><?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Data</th>
        <th>Funcionário</th>
        <th>Motivo</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($warnings as $warning): ?>
        <tr>
          <td><?= date_br($warning['warning_date']) ?></td>
          <td>
            <strong><?= e($warning['full_name']) ?></strong><br>
            <span class="muted"><?= e(($warning['employee_code'] ?: '--') . ' â€¢ ' . ($warning['cpf'] ?: 'Sem CPF')) ?></span>
          </td>
          <td><?= e($warning['reason']) ?></td>
          <td><span class="status"><?= e(display_text($warning['status'])) ?></span></td>
          <td class="actions">
            <a class="button small info" href="<?= url('warning_form', ['id' => $warning['id']]) ?>">Editar</a>
            <a class="button small success" target="_blank" href="<?= url('warning_print', ['id' => $warning['id']]) ?>">Imprimir</a>
            <form method="post" action="<?= url('warning_delete') ?>" onsubmit="return confirm('Apagar esta advertência?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$warning['id'] ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$warnings): ?><tr><td colspan="5">Nenhuma advertência encontrada com os filtros atuais.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
