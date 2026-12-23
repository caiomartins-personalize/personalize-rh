<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$employeeId) {
        $selectedEmployee = $employee;
        break;
    }
}
$rangeLabel = date_br($startDate) . ' até ' . date_br($endDate);
?>

<section class="panel report-panel">
  <form method="get" class="smart-filter-form range-filter-form">
    <input type="hidden" name="page" value="ficha_reports">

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

    <label>Tipo do equipamento
      <select name="sheet_type">
        <option value="" <?= selected($sheetType, '') ?>>Todos</option>
        <option value="epi" <?= selected($sheetType, 'epi') ?>>EPI</option>
        <option value="epc" <?= selected($sheetType, 'epc') ?>>EPC</option>
        <option value="equipamento_individual" <?= selected($sheetType, 'equipamento_individual') ?>>Equipamento Individual</option>
      </select>
    </label>

    <div class="filter-block">
      <label>Período</label>
      <div class="range-picker" data-range-picker>
        <input type="hidden" name="start_date" value="<?= e($startDate) ?>" data-range-start>
        <input type="hidden" name="end_date" value="<?= e($endDate) ?>" data-range-end>
        <button type="button" class="range-trigger" data-range-trigger>
          <span class="range-trigger-label" data-range-label><?= e($rangeLabel) ?></span>
        </button>
        <div class="range-popover hidden" data-range-popover>
          <div class="range-popover-header">
            <strong>Período do relatório</strong>
            <button class="icon-button" type="button" data-range-close title="Fechar">&times;</button>
          </div>
          <div class="range-preview">
            <div><small>Início</small><strong data-range-start-text><?= e(date_br($startDate)) ?></strong></div>
            <div><small>Fim</small><strong data-range-end-text><?= e(date_br($endDate)) ?></strong></div>
          </div>
          <div class="range-popover-body">
            <div class="range-calendars">
              <section class="calendar-panel">
                <div class="calendar-nav">
                  <button type="button" data-range-shift-start="-1">&#8249;</button>
                  <strong data-range-month-label="start"></strong>
                  <button type="button" data-range-shift-start="1">&#8250;</button>
                </div>
                <div class="calendar-weekdays"><span>Dom</span><span>Seg</span><span>Ter</span><span>Qua</span><span>Qui</span><span>Sex</span><span>Sáb</span></div>
                <div class="calendar-grid" data-range-calendar="start"></div>
              </section>
              <section class="calendar-panel">
                <div class="calendar-nav">
                  <button type="button" data-range-shift-end="-1">&#8249;</button>
                  <strong data-range-month-label="end"></strong>
                  <button type="button" data-range-shift-end="1">&#8250;</button>
                </div>
                <div class="calendar-weekdays"><span>Dom</span><span>Seg</span><span>Ter</span><span>Qua</span><span>Qui</span><span>Sex</span><span>Sáb</span></div>
                <div class="calendar-grid" data-range-calendar="end"></div>
              </section>
            </div>
            <aside class="range-presets">
              <button type="button" data-range-preset="today">Hoje</button>
              <button type="button" data-range-preset="week">Esta semana</button>
              <button type="button" data-range-preset="month">Este mês</button>
              <button type="button" data-range-preset="last-month">Mês passado</button>
              <button type="button" data-range-preset="30d">Últimos 30 dias</button>
            </aside>
          </div>
          <div class="form-actions">
            <button class="button" type="button" data-range-cancel>Cancelar</button>
            <button class="button primary" type="button" data-range-apply>Aplicar período</button>
          </div>
        </div>
      </div>
    </div>

    <div class="filter-actions filter-actions-inline">
      <button class="button primary">Aplicar filtros</button>
      <a class="button success" href="<?= url('ficha_reports', ['employee_id' => $employeeId, 'sheet_type' => $sheetType, 'start_date' => $startDate, 'end_date' => $endDate, 'format' => 'csv']) ?>">Exportar CSV</a>
      <button class="button" type="button" onclick="window.print()">Gerar PDF</button>
    </div>
  </form>
</section>

<section class="panel table-wrap desktop-records">
  <div class="panel-head">
    <h2>Resultado</h2>
    <span class="muted"><?= count($rows) ?> registro(s)</span>
  </div>
  <table>
    <thead><tr><th>Data</th><th>Funcionário</th><th>Cargo</th><th>Tipo</th><th>Entrega</th><th>Item</th><th>CA</th><th>Validade</th><th>Tamanho</th><th>Qtd</th><th>Vencimento</th><th>Responsável</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= date_br($row['delivery_date']) ?></td>
          <td><?= e($row['full_name']) ?></td>
          <td><?= e($row['job_name'] ?? '-') ?></td>
          <td><?= e(ficha_type_label($row['sheet_type'])) ?></td>
          <td><?= e(epi_delivery_type_label($row['delivery_type'])) ?></td>
          <td><?= e($row['item_name']) ?></td>
          <td><?= e($row['ca']) ?></td>
          <td><?= $row['validity_months'] ? e($row['validity_months']) . ' meses' : 'Indeterminada' ?></td>
          <td><?= e($row['size_option']) ?></td>
          <td><?= (int)$row['quantity'] ?></td>
          <td><?= date_br($row['expires_at']) ?></td>
          <td><?= e($row['responsible']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="12">Nenhum registro encontrado para os filtros selecionados.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<div class="mobile-records">
  <?php foreach ($rows as $row): ?>
    <article class="mobile-record">
      <h3><?= e($row['item_name']) ?></h3>
      <span><?= e($row['full_name']) ?> · <?= e(ficha_type_label($row['sheet_type'])) ?></span>
      <dl class="record-details">
        <div><dt>Entrega</dt><dd><?= e(date_br($row['delivery_date'])) ?></dd></div>
        <div><dt>Vencimento</dt><dd><?= e(date_br($row['expires_at'])) ?></dd></div>
      </dl>
      <details>
        <summary>Detalhes</summary>
        <dl class="record-details">
          <div><dt>Cargo</dt><dd><?= e($row['job_name'] ?: '—') ?></dd></div>
          <div><dt>Tipo de entrega</dt><dd><?= e(epi_delivery_type_label($row['delivery_type'])) ?></dd></div>
          <div><dt>CA</dt><dd><?= e($row['ca'] ?: '—') ?></dd></div>
          <div><dt>Validade</dt><dd><?= $row['validity_months'] ? (int)$row['validity_months'] . ' meses' : 'Indeterminada' ?></dd></div>
          <div><dt>Tamanho</dt><dd><?= e($row['size_option'] ?: '—') ?></dd></div>
          <div><dt>Quantidade</dt><dd><?= (int)$row['quantity'] ?></dd></div>
          <div><dt>Responsável</dt><dd><?= e($row['responsible']) ?></dd></div>
        </dl>
      </details>
    </article>
  <?php endforeach; ?>
  <?php if (!$rows): ?><p class="panel">Nenhum registro encontrado para os filtros selecionados.</p><?php endif; ?>
</div>
