<?php
$hasFilters = $payslipType !== '' || (can_manage() && ($employeeId > 0 || $competence !== ''));
$monthLabel = $competence !== '' ? month_br($competence) : 'Selecione a competência';
?>

<section class="panel smart-filter-panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Lista de holerites</h2>
    </div>
    <?php if (can_manage()): ?><a class="button primary" href="<?= e(url('payslip_form')) ?>">Novo holerite</a><?php endif; ?>
  </div>

  <?php if (can_manage()): ?>
    <form method="get" class="smart-filter-form payslip-filter-form">
      <input type="hidden" name="page" value="payslips">

      <div class="filter-block">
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
                <span><?= e(($employee['employee_code'] ?: '--') . ' • ' . ($employee['cpf'] ?: 'Sem CPF')) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="filter-block">
        <label>Competência</label>
        <div class="month-picker" data-month-picker>
          <input type="hidden" name="competence" value="<?= e($competence) ?>" data-month-value>
          <button type="button" class="month-trigger" data-month-trigger>
            <span class="month-trigger-label" data-month-label><?= e($monthLabel) ?></span>
            <span class="month-trigger-icon" aria-hidden="true">▾</span>
          </button>
          <div class="month-popover hidden" data-month-popover>
            <div class="month-popover-header">
              <strong>Competência</strong>
              <button class="icon-button" type="button" data-month-close title="Fechar">&times;</button>
            </div>
            <div class="calendar-nav month-nav">
              <button type="button" data-month-year-shift="-1">&#8249;</button>
              <strong data-month-year-label><?= e(substr($competence ?: date('Y-m'), 0, 4)) ?></strong>
              <button type="button" data-month-year-shift="1">&#8250;</button>
            </div>
            <div class="month-grid" data-month-grid></div>
            <div class="form-actions month-actions">
              <button class="button" type="button" data-month-clear>Limpar</button>
              <button class="button primary" type="button" data-month-current>Este mês</button>
            </div>
          </div>
        </div>
      </div>

      <label class="filter-block">Tipo
        <select name="payslip_type">
          <option value="">Todos</option>
          <?php foreach (payroll_types() as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= selected($payslipType, $value) ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="filter-actions filter-actions-inline">
        <button class="button primary" type="submit">Aplicar filtros</button>
        <?php if ($hasFilters): ?><a class="button" href="<?= e(url('payslips')) ?>">Limpar</a><?php endif; ?>
      </div>
    </form>

    <?php if ($hasFilters): ?>
      <div class="directory-meta">
        <strong><?= count($payslips) ?> registro(s)</strong>
        <div class="active-filter-list">
          <?php if ($selectedEmployee): ?><span class="filter-pill">Funcionário: <?= e($selectedEmployee['full_name']) ?></span><?php endif; ?>
          <?php if ($competence !== ''): ?><span class="filter-pill">Competência: <?= e(month_br($competence)) ?></span><?php endif; ?>
          <?php if ($payslipType !== ''): ?><span class="filter-pill">Tipo: <?= e(payroll_types()[$payslipType]) ?></span><?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section class="panel table-wrap desktop-records">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Competência</th>
        <th>Funcionário</th>
        <th>Tipo</th>
        <th>Criado em</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($payslips as $payslip): ?>
        <tr>
          <td><?= month_br($payslip['competence']) ?></td>
          <td>
            <strong><?= e($payslip['full_name']) ?></strong><br>
            <?php if (can_manage()): ?><span class="muted"><?= e(($payslip['employee_code'] ?: '--') . ' • ' . ($payslip['cpf'] ?: 'Sem CPF')) ?></span><?php endif; ?>
          </td>
          <td><?= e(payroll_label($payslip)) ?></td>
          <td><?= date_br($payslip['created_at']) ?></td>
          <td class="actions">
            <?php if (can_manage()): ?>
              <a class="button small info" href="<?= e(url('payslip_form', ['id' => $payslip['id']])) ?>">Editar</a>
              <a class="button small" href="<?= e(url('payslip_form', ['source_id' => $payslip['id']])) ?>">Copiar</a>
            <?php endif; ?>
            <a class="button small success" href="<?= e(url('payslip_print', ['id' => $payslip['id']])) ?>" target="_blank">Imprimir</a>
            <?php if (can_manage()): ?>
              <form method="post" action="<?= e(url('payslip_delete')) ?>" onsubmit="return confirm('Apagar este holerite?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$payslip['id'] ?>">
                <button class="link-button">Apagar</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$payslips): ?><tr><td colspan="5">Nenhum holerite lançado.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<div class="mobile-records">
  <?php foreach ($payslips as $payslip): ?>
    <article class="mobile-record">
      <h3><?= e($payslip['full_name']) ?></h3>
      <dl class="record-details">
        <div><dt>Tipo</dt><dd><?= e(payroll_label($payslip)) ?></dd></div>
        <div><dt>Competência</dt><dd><?= e(month_br($payslip['competence'])) ?></dd></div>
      </dl>
      <div class="actions">
        <?php if (can_manage()): ?>
          <a class="button small info" href="<?= e(url('payslip_form', ['id' => $payslip['id']])) ?>">Editar</a>
          <a class="button small" href="<?= e(url('payslip_form', ['source_id' => $payslip['id']])) ?>">Copiar</a>
        <?php endif; ?>
        <a class="button small" href="<?= e(url('payslip_print', ['id' => $payslip['id']])) ?>" target="_blank">Imprimir</a>
        <?php if (can_manage()): ?>
          <form method="post" action="<?= e(url('payslip_delete')) ?>" onsubmit="return confirm('Apagar este holerite?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$payslip['id'] ?>">
            <button class="link-button">Apagar</button>
          </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$payslips): ?><p class="panel">Nenhum holerite encontrado nesta consulta.</p><?php endif; ?>
</div>
