<?php
$hasFilters = $employeeId > 0 || $deliveryType !== '' || $startDate !== date('Y-m-01') || $endDate !== date('Y-m-t');
$rangeLabel = date_br($startDate) . ' até ' . date_br($endDate);
?>

<?php if ($expiringOnly): ?>
  <div class="profile-tabs"><span class="filter-pill">Vencidos e próximos 30 dias</span>
    <a class="button small" href="<?= e(url('epi_deliveries', ['sheet_type' => $sheetType, 'employee_id' => $employeeId])) ?>">Ver entregas e trocas</a>
  </div>
<?php else: ?>
<section class="panel smart-filter-panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Entregas e trocas</h2>
    </div>
    <a class="button primary" href="<?= url('epi_delivery_form', ['sheet_type' => $sheetType]) ?>">Nova entrega/troca</a>
  </div>

  <form method="get" class="smart-filter-form range-filter-form">
    <input type="hidden" name="page" value="epi_deliveries">
    <input type="hidden" name="sheet_type" value="<?= e($sheetType) ?>">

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

    <label>Tipo
      <select name="delivery_type">
        <option value="">Todos</option>
        <option value="admissao" <?= selected($deliveryType, 'admissao') ?>>Admissão</option>
        <option value="periodico_troca" <?= selected($deliveryType, 'periodico_troca') ?>>Periódico ou Troca</option>
        <option value="mudanca_funcao" <?= selected($deliveryType, 'mudanca_funcao') ?>>Mudança de Função</option>
        <option value="primeira_entrega" <?= selected($deliveryType, 'primeira_entrega') ?>>Primeira Entrega</option>
        <option value="perda" <?= selected($deliveryType, 'perda') ?>>Perda</option>
        <option value="reforco_seguranca" <?= selected($deliveryType, 'reforco_seguranca') ?>>Reforço de Segurança</option>
        <option value="atualizacao_normas" <?= selected($deliveryType, 'atualizacao_normas') ?>>Atualização de Normas</option>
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
            <strong>Período das fichas</strong>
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
      <button class="button primary" type="submit">Aplicar filtros</button>
      <?php if ($hasFilters): ?><a class="button" href="<?= url('epi_deliveries', ['sheet_type' => $sheetType]) ?>">Limpar</a><?php endif; ?>
    </div>
  </form>

  <?php if ($hasFilters): ?>
    <div class="directory-meta">
      <strong><?= count($deliveries) ?> registro(s)</strong>
      <div class="active-filter-list">
        <?php if ($selectedEmployee): ?><span class="filter-pill">Funcionário: <?= e($selectedEmployee['full_name']) ?></span><?php endif; ?>
        <?php if ($deliveryType !== ''): ?><span class="filter-pill">Tipo: <?= e(epi_delivery_type_label($deliveryType)) ?></span><?php endif; ?>
        <span class="filter-pill info"><?= e($rangeLabel) ?></span>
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
        <th>Tipo</th>
        <th>Responsável</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($deliveries as $delivery): ?>
        <tr>
          <td><?= date_br($delivery['delivery_date']) ?></td>
          <td>
            <strong><?= e($delivery['full_name']) ?></strong><br>
            <span class="muted"><?= e(($delivery['employee_code'] ?: '--') . ' • ' . ($delivery['cpf'] ?: 'Sem CPF')) ?></span>
          </td>
          <td><?= e(epi_delivery_type_label($delivery['delivery_type'])) ?></td>
          <td><?= e($delivery['responsible']) ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('epi_delivery_form', ['id' => $delivery['id'], 'sheet_type' => $sheetType]) ?>">Editar</a>
            <a class="button small success" href="<?= url('epi_delivery_print', ['id' => $delivery['id']]) ?>" target="_blank">Imprimir</a>
            <form method="post" action="<?= url('epi_delivery_delete') ?>" onsubmit="return confirm('Apagar esta entrega?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$delivery['id'] ?>">
              <input type="hidden" name="sheet_type" value="<?= e($sheetType) ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$deliveries): ?><tr><td colspan="5">Nenhuma entrega cadastrada para <?= e($sheetShortLabel) ?>.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php endif; ?>
<section class="panel table-wrap">
  <div class="panel-head"><h2>Itens vencidos ou vencendo em 30 dias</h2></div>
  <table class="directory-table">
    <thead><tr><th>Funcionário</th><th>Item</th><th>CA</th><th>Vencimento</th></tr></thead>
    <tbody>
      <?php foreach ($expiring as $item): ?>
        <tr>
          <td>
            <strong><?= e($item['full_name']) ?></strong><br>
            <span class="muted"><?= e(($item['employee_code'] ?: '--') . ' • ' . ($item['cpf'] ?: 'Sem CPF')) ?></span>
          </td>
          <td><?= e($item['item_name']) ?></td>
          <td><?= e($item['ca']) ?></td>
          <td><?= date_br($item['expires_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$expiring): ?><tr><td colspan="4">Nenhum item vencendo nos próximos 30 dias.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
