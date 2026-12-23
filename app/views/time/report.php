<?php
$selectedEmployee = null;
if (can_manage()) {
    foreach ($employees as $item) {
        if ((int)$item['id'] === (int)$employeeId) {
            $selectedEmployee = $item;
            break;
        }
    }
}

$rangeLabel = $filterMode === 'competence'
    ? 'Competência ' . month_br($competence)
    : date_br($start) . ' até ' . date_br($end);
?>

<section class="panel smart-filter-panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Período e funcionário</h2>
    </div>
    <?php if ($employee): ?><span class="filter-pill info"><?= e($rangeLabel) ?></span><?php endif; ?>
  </div>

  <form method="get" class="smart-filter-form range-filter-form">
    <input type="hidden" name="page" value="time_report">

    <?php if (can_manage()): ?>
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
            <?php foreach ($employees as $item): ?>
              <button
                class="smart-combobox-option"
                type="button"
                data-combobox-option
                data-value="<?= (int)$item['id'] ?>"
                data-label="<?= e($item['full_name']) ?>"
                data-search="<?= e(strtolower(trim($item['full_name'] . ' ' . ($item['cpf'] ?? '') . ' ' . ($item['employee_code'] ?? '')))) ?>"
              >
                <strong><?= e($item['full_name']) ?></strong>
                <span><?= e(($item['employee_code'] ?: '--') . ' • ' . ($item['cpf'] ?: 'Sem CPF')) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php else: ?>
      <input type="hidden" name="employee_id" value="<?= e($employeeId) ?>">
    <?php endif; ?>

    <div class="filter-block">
      <label>Modo de consulta</label>
      <div class="segmented-control" data-segmented-control>
        <label class="segment-option">
          <input type="radio" name="filter_mode" value="competence" <?= $filterMode === 'competence' ? 'checked' : '' ?>>
          <span>Competência</span>
        </label>
        <label class="segment-option">
          <input type="radio" name="filter_mode" value="custom" <?= $filterMode === 'custom' ? 'checked' : '' ?>>
          <span>Período</span>
        </label>
      </div>
    </div>

    <div class="filter-block" data-mode-panel="competence" <?= $filterMode === 'competence' ? '' : 'hidden' ?>>
      <label>Competência</label>
      <input class="month-field" type="month" name="competence" value="<?= e($competence) ?>">
    </div>

    <div class="filter-block" data-mode-panel="custom" <?= $filterMode === 'custom' ? '' : 'hidden' ?>>
      <label>Período</label>
      <div class="range-picker" data-range-picker>
        <input type="hidden" name="start_date" value="<?= e($start) ?>" data-range-start>
        <input type="hidden" name="end_date" value="<?= e($end) ?>" data-range-end>
        <button type="button" class="range-trigger" data-range-trigger>
          <span class="range-trigger-label" data-range-label><?= e(date_br($start) . ' até ' . date_br($end)) ?></span>
        </button>
        <div class="range-popover hidden" data-range-popover>
          <div class="range-popover-header">
            <strong>Período da folha</strong>
            <button class="icon-button" type="button" data-range-close title="Fechar">&times;</button>
          </div>
          <div class="range-preview">
            <div><small>Início</small><strong data-range-start-text><?= e(date_br($start)) ?></strong></div>
            <div><small>Fim</small><strong data-range-end-text><?= e(date_br($end)) ?></strong></div>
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
      <button class="button primary" type="submit">Gerar folha</button>
      <?php if ($employee): ?><button class="button info" type="button" onclick="window.print()">Imprimir/PDF</button><?php endif; ?>
    </div>
  </form>
</section>

<?php if ($employee && $result): ?>
  <div class="profile-tabs report-panel">
    <span class="filter-pill"><?= e($rangeLabel) ?></span>
    <span class="filter-pill">Saldo do período <?= e(minutes_to_time((int)$result['final_balance'])) ?></span>
    <span class="filter-pill"><?= $filterMode !== 'competence' ? 'Consulta por intervalo' : ($periodClosed ? 'Competência fechada' : 'Competência em aberto') ?></span>
  </div>
  <?php if ($periodClosed): ?>
    <div class="alert info">Esta competência está fechada para este funcionário. Reabra o mês no Banco de Horas antes de alterar batidas ou abonos.</div>
  <?php endif; ?>
  <section class="panel employee-summary-panel">
    <div class="employee-summary-main">
      <strong><?= e($employee['full_name']) ?></strong>
      <span><?= e($employee['job_name'] ?? 'Sem cargo') ?></span>
      <span><?= e($employee['cpf']) ?></span>
    </div>
    <div class="employee-summary-side">
      <span>Período</span>
      <strong><?= e($rangeLabel) ?></strong>
    </div>
  </section>

  <section class="point-sheet">
    <header>
      <div>
        <?php if (setting('print_logo_path')): ?><img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="Logo"><?php else: ?><strong>Personalize Comunicação Visual</strong><?php endif; ?>
        <span>Folha de ponto</span>
      </div>
      <div>
        Funcionário: <strong><?= e($employee['full_name']) ?></strong><br>
        Cargo: <?= e($employee['job_name'] ?? '-') ?><br>
        CPF: <?= e($employee['cpf']) ?><br>
        Período: <?= date_br($start) ?> até <?= date_br($end) ?>
      </div>
    </header>
    <div class="legend report-panel">
      <span><i class="dot importado"></i> Importado</span>
      <span><i class="dot manual"></i> Manual</span>
      <span><i class="dot corrigido"></i> Corrigido</span>
    </div>
    <div class="table-wrap">
      <table class="point-edit-table">
        <thead><tr><th>Data</th><th>Batidas</th><th>Previsto</th><th>Trabalhado</th><th>Noturno</th><th>Hora reduzida</th><th>Resultado</th><th>Status</th><th class="report-panel"></th></tr></thead>
        <tbody>
          <?php $totalExpected = 0; $totalWorked = 0; $totalNight = 0; $totalNightReduced = 0; $totalBalance = 0; ?>
          <?php foreach ($result['days'] as $day): ?>
            <?php
              $hasImported = false;
              $sources = [];
              foreach ($day['entries'] as $entry) {
                  $sources[] = $entry['source'] ?? 'importado';
                  if (($entry['source'] ?? 'importado') === 'importado') {
                      $hasImported = true;
                  }
              }
              $dayClosed = $day['closed'];
              $canEditDay = !$dayClosed && (!$hasImported || $canEditImported);
              $totalExpected += (int)$day['expected'];
              $totalWorked += (int)$day['worked'];
              $totalNight += (int)($day['night_minutes'] ?? 0);
              $totalNightReduced += (int)($day['night_reduced_minutes'] ?? 0);
              if ($day['balance'] !== null) {
                  $totalBalance += (int)$day['balance'];
              }
              $rowClass = in_array('corrigido', $sources, true) ? 'corrigido' : (in_array('manual', $sources, true) ? 'manual' : 'importado');
              $times = array_values(array_map(fn($entry) => substr((string)$entry['entry_time'], 0, 5), $day['entries']));
              $isEditing = $editDate === $day['date'];
              $editTimes = $times;
              $expectedFields = max((int)($day['expected_punches'] ?? 0), count($editTimes), 1);
              if ($isEditing) {
                  $expectedFields += (int)$extraPunches;
              }
              while (count($editTimes) < $expectedFields) {
                  $editTimes[] = '';
              }
              $absence = $dayAbsences[$day['date']] ?? null;
              $isAbonoOpen = $abonoDate === $day['date'];
            ?>
            <tr class="point-row <?= e($rowClass) ?>">
              <td><?= date_br($day['date']) ?></td>
              <td>
                <div class="point-view <?= $isEditing ? 'hidden' : '' ?>" data-point-view="<?= e($day['date']) ?>">
                  <?php foreach ($day['entries'] as $entry): ?>
                    <span class="time-chip <?= e($entry['source'] ?? 'importado') ?>"><?= e(substr((string)$entry['entry_time'], 0, 5)) ?> <?= e(display_text($entry['direction'])) ?></span>
                  <?php endforeach; ?>
                  <?php if (!$day['entries']): ?><span class="muted">Sem batidas</span><?php endif; ?>
                </div>
                <?php if ($canEditDay): ?>
                  <form id="point-form-<?= e($day['date']) ?>" class="point-edit-form <?= $isEditing ? '' : 'hidden' ?> report-panel" data-point-form="<?= e($day['date']) ?>" method="post" action="<?= url('time_day_save') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="employee_id" value="<?= e($employeeId) ?>">
                    <input type="hidden" name="entry_date" value="<?= e($day['date']) ?>">
                    <input type="hidden" name="filter_mode" value="<?= e($filterMode) ?>">
                    <input type="hidden" name="competence" value="<?= e($competence) ?>">
                    <input type="hidden" name="start_date" value="<?= e($start) ?>">
                    <input type="hidden" name="end_date" value="<?= e($end) ?>">
                    <input name="reason" required maxlength="1000" aria-label="Motivo da inclusão ou correção" placeholder="Motivo da inclusão ou correção">
                    <div class="time-input-list" data-time-list>
                      <?php foreach ($editTimes as $timeValue): ?>
                        <div class="time-input-row">
                          <input type="time" name="times[]" value="<?= e($timeValue) ?>">
                          <button class="icon-button danger-soft" type="button" data-remove-time title="Remover batida">&times;</button>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <button class="button small info" type="button" data-add-time>Adicionar batida</button>
                    <?php if ($day['can_confirm_partial']): ?>
                      <label class="mini-check">
                        <input type="checkbox" name="confirm_partial" value="1" <?= $day['partial_confirmed'] ? 'checked' : '' ?>>
                        Confirmar jornada parcial
                      </label>
                    <?php endif; ?>
                  </form>
                <?php endif; ?>
              </td>
              <td><?= minutes_to_time((int)$day['expected']) ?></td>
              <td><?= minutes_to_time((int)$day['worked']) ?></td>
              <td><?= ($day['shift_code'] ?? '') === 'noturno' ? minutes_to_time((int)($day['night_minutes'] ?? 0)) : '-' ?></td>
              <td><?= ($day['shift_code'] ?? '') === 'noturno' ? minutes_to_time((int)($day['night_reduced_minutes'] ?? 0)) : '-' ?></td>
              <td class="day-total"><?= e(time_bank_result_label($day)) ?><?php if ($day['provisional_balance'] !== null): ?><br><small>Provisório</small><?php endif; ?></td>
              <td><span class="status"><?= e(display_text($day['status'])) ?></span><?php if (!empty($day['issue'])): ?><br><small class="muted"><?= e($day['issue']) ?></small><?php endif; ?></td>
              <td class="actions report-panel">
                <?php if ($canEditDay): ?>
                  <?php if ($isEditing): ?>
                    <button class="icon-action save" type="submit" form="point-form-<?= e($day['date']) ?>" title="Salvar">&#10003;</button>
                    <button class="icon-action cancel" type="button" data-cancel-day="<?= e($day['date']) ?>" title="Cancelar">&times;</button>
                  <?php else: ?>
                    <button class="icon-action" type="button" data-edit-day="<?= e($day['date']) ?>" title="Editar">&#9998;</button>
                    <button class="icon-action save hidden" type="submit" form="point-form-<?= e($day['date']) ?>" data-save-day="<?= e($day['date']) ?>" title="Salvar">&#10003;</button>
                    <button class="icon-action cancel hidden" type="button" data-cancel-day="<?= e($day['date']) ?>" title="Cancelar">&times;</button>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="muted">Restrito</span>
                <?php endif; ?>
                <?php if (!$absence && !$dayClosed): ?>
                  <button class="button small" type="button" data-abono-toggle="<?= e($day['date']) ?>">Abonar</button>
                <?php elseif ($absence && !$dayClosed): ?>
                  <form method="post" action="<?= url('time_day_absence_delete') ?>" onsubmit="return confirm('Remover este abono?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e($absence['id']) ?>">
                    <input type="hidden" name="employee_id" value="<?= e($employeeId) ?>">
                    <input type="hidden" name="filter_mode" value="<?= e($filterMode) ?>">
                    <input type="hidden" name="competence" value="<?= e($competence) ?>">
                    <input type="hidden" name="start_date" value="<?= e($start) ?>">
                    <input type="hidden" name="end_date" value="<?= e($end) ?>">
                    <button class="button small success" type="submit">Abonado: <?= e($absence['type_name']) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php if (!$absence && !$dayClosed): ?>
              <tr class="abono-row <?= $isAbonoOpen ? '' : 'hidden' ?> report-panel" data-abono-row="<?= e($day['date']) ?>">
                <td colspan="9">
                  <form method="post" action="<?= url('time_day_absence_save') ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="employee_id" value="<?= e($employeeId) ?>">
                    <input type="hidden" name="absence_date" value="<?= e($day['date']) ?>">
                    <input type="hidden" name="filter_mode" value="<?= e($filterMode) ?>">
                    <input type="hidden" name="competence" value="<?= e($competence) ?>">
                    <input type="hidden" name="start_date" value="<?= e($start) ?>">
                    <input type="hidden" name="end_date" value="<?= e($end) ?>">
                    <select name="absence_type_id" required>
                      <option value="">Motivo do abono</option>
                      <?php foreach ($absenceTypes as $type): ?><option value="<?= $type['id'] ?>"><?= e($type['name']) ?></option><?php endforeach; ?>
                    </select>
                    <input name="notes" placeholder="Observação">
                    <button class="button primary">Salvar abono</button>
                  </form>
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="2">Total do período</th><th><?= minutes_to_time($totalExpected) ?></th><th><?= minutes_to_time($totalWorked) ?></th><th><?= minutes_to_time($totalNight) ?></th><th><?= minutes_to_time($totalNightReduced) ?></th><th><?= minutes_to_time($totalBalance) ?></th><th colspan="2"></th></tr></tfoot>
      </table>
    </div>
    <div class="signature">Assinatura do funcionário</div>
  </section>
<?php endif; ?>
