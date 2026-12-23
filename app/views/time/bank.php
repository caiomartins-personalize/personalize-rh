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
    <?php if ($result): ?><span class="filter-pill info"><?= e($rangeLabel) ?></span><?php endif; ?>
  </div>

  <form method="get" class="smart-filter-form range-filter-form">
    <input type="hidden" name="page" value="time_bank">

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
            <strong>Período do banco de horas</strong>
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
      <button class="button primary" type="submit">Calcular</button>
      <?php if ($result): ?><a class="button info" target="_blank" href="<?= url('time_bank_print', ['employee_id' => $employeeId, 'start_date' => $start, 'end_date' => $end]) ?>">Imprimir/PDF</a><?php endif; ?>
    </div>
  </form>
</section>

<?php if (can_manage() && $filterMode === 'competence' && $pendingOnly): ?>
  <div class="profile-tabs"><span class="filter-pill">Com dias pendentes · <?= e(month_br($competence)) ?></span>
    <a class="button small" href="<?= e(url('time_bank', ['competence' => $competence])) ?>">Mostrar todos</a>
  </div>
  <?php if (!$closingOverview): ?><p class="panel">Nenhum funcionário com dias pendentes nesta competência.</p><?php endif; ?>
<?php endif; ?>
<?php if (can_manage() && $filterMode === 'competence' && $closingOverview): ?>
  <section class="panel table-wrap">
    <div class="panel-head">
      <div>
        <h2>Acompanhamento de fechamentos</h2>
        <p class="muted">Situação individual da competência <?= e(month_br($competence)) ?>.</p>
      </div>
    </div>
    <table class="directory-table">
      <thead><tr><th>Funcionário</th><th>Status</th><th>Dias pendentes</th><th>Saldo atual</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($closingOverview as $overview): ?>
          <tr>
            <td><strong><?= e($overview['employee']['full_name']) ?></strong><br><span class="muted">Código: <?= e($overview['employee']['employee_code'] ?: '--') ?></span></td>
            <td><span class="status <?= e($overview['status']) ?>"><?= e(display_text($overview['status'])) ?></span></td>
            <td><?= (int)$overview['pending'] ?></td>
            <td><?= minutes_to_time((int)$overview['balance']) ?></td>
            <td class="actions"><a class="button small info" href="<?= url('time_bank', ['employee_id' => $overview['employee']['id'], 'filter_mode' => 'competence', 'competence' => $competence]) ?>">Consultar</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>

<?php if ($result): ?>
  <?php if ($employee): ?>
    <section class="panel employee-summary-panel">
      <div class="employee-summary-main">
        <strong><?= e($employee['full_name']) ?></strong>
        <span><?= e($employee['job_name'] ?? 'Sem cargo') ?></span>
        <span><?= e($employee['cpf'] ?? '-') ?></span>
      </div>
      <div class="employee-summary-side">
        <span>Consulta atual</span>
        <strong><?= e($rangeLabel) ?></strong>
      </div>
    </section>
  <?php endif; ?>

  <div class="metric-grid metric-grid-tight">
    <?php if ($filterMode === 'competence'): ?><article class="metric"><span>Saldo anterior</span><strong><?= minutes_to_time($previousBalance) ?></strong></article><?php endif; ?>
    <article class="metric"><span>Saldo do período</span><strong><?= minutes_to_time($result['period_balance']) ?></strong></article>
    <article class="metric"><span>Horas noturnas</span><strong><?= minutes_to_time($result['period_night_minutes'] ?? 0) ?></strong></article>
    <article class="metric"><span>Horas noturnas reduzidas</span><strong><?= minutes_to_time($result['period_night_reduced_minutes'] ?? 0) ?></strong></article>
    <article class="metric"><span>Ajustes manuais</span><strong><?= minutes_to_time($result['adjustment_total']) ?></strong></article>
    <article class="metric"><span><?= $filterMode === 'competence' ? 'Saldo acumulado' : 'Resultado do período' ?></span><strong><?= minutes_to_time($filterMode === 'competence' ? $accumulatedBalance : $result['final_balance']) ?></strong></article>
    <article class="metric"><span>Dias pendentes</span><strong><?= (int)$result['pending'] ?></strong></article>
  </div>

  <?php if (can_manage()): ?>
    <section class="panel section-panel">
      <div class="panel-head"><div><h2>Fechamento mensal</h2><p class="muted">O fechamento bloqueia alterações de ponto, abonos, ajustes e importações desta competência para este funcionário.</p></div></div>
      <?php if ($filterMode !== 'competence'): ?>
        <div class="alert info">O fechamento é realizado por competência. Selecione o modo Competência para fechar um mês.</div>
      <?php elseif ($closing && ($closing['status'] ?? 'fechado') === 'fechado'): ?>
        <div class="alert success">Competência fechada em <?= date_br(substr((string)$closing['closed_at'], 0, 10)) ?>. Saldo consolidado: <strong><?= minutes_to_time((int)$closing['final_balance_minutes']) ?></strong>.</div>
        <?php if (is_time_bank_manager()): ?>
          <form method="post" action="<?= url('time_reopen_month') ?>" class="inline-form" onsubmit="return confirm('Reabrir esta competência liberará novas correções para este funcionário. Continuar?')">
            <?= csrf_field() ?>
            <input type="hidden" name="employee_id" value="<?= e($employeeId) ?>">
            <input type="hidden" name="competence" value="<?= e($competence) ?>">
            <input name="reason" required placeholder="Motivo da reabertura">
            <button class="button danger" type="submit">Reabrir mês</button>
          </form>
        <?php endif; ?>
      <?php elseif ($closingIssues): ?>
        <div class="alert danger"><strong>Não é possível fechar este mês.</strong><br>Regularize os dias abaixo na Folha de Ponto:</div>
        <ul class="compact-list">
          <?php foreach ($closingIssues as $issue): ?><li><?= date_br($issue['date']) ?>: <?= e($issue['message']) ?></li><?php endforeach; ?>
        </ul>
        <a class="button info" href="<?= url('time_report', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]) ?>">Abrir folha de ponto</a>
      <?php elseif ($closingPrerequisite && $closingPrerequisite['message']): ?>
        <div class="alert danger"><?= e($closingPrerequisite['message']) ?></div>
      <?php elseif (is_time_bank_manager()): ?>
        <?php if ($closing && ($closing['status'] ?? '') === 'reaberto'): ?><div class="alert info">Este mês foi reaberto e precisa ser fechado novamente depois das correções.</div><?php endif; ?>
        <form method="post" action="<?= url('time_close_month') ?>" class="inline-form" onsubmit="return confirm('Fechar esta competência para o funcionário selecionado?')">
          <?= csrf_field() ?>
          <input type="hidden" name="employee_id" value="<?= e($employeeId) ?>">
          <input type="hidden" name="filter_mode" value="competence">
          <input type="hidden" name="competence" value="<?= e($competence) ?>">
          <span class="filter-pill info"><?= e(month_br($competence)) ?></span>
          <button class="button primary" type="submit">Fechar mês</button>
        </form>
      <?php else: ?>
        <div class="alert info">A conferência está concluída. Diretor ou Gerente pode realizar o fechamento.</div>
      <?php endif; ?>
    </section>

    <?php if (!($filterMode === 'competence' && $closing && ($closing['status'] ?? '') === 'fechado')): ?>
    <section class="panel section-panel">
      <div class="panel-head"><h2>Lançamento manual de horas</h2></div>
      <form method="post" class="form-grid compact">
        <?= csrf_field() ?>
        <input type="hidden" name="employee_id" value="<?= e($employeeId) ?>">
        <input type="hidden" name="filter_mode" value="<?= e($filterMode) ?>">
        <input type="hidden" name="competence" value="<?= e($competence) ?>">
        <input type="hidden" name="start_date" value="<?= e($start) ?>">
        <input type="hidden" name="end_date" value="<?= e($end) ?>">
        <label>Data<input type="date" name="adjustment_date" value="<?= e($end) ?>" required></label>
        <label>Tipo<select name="kind"><option value="credit">Crédito</option><option value="debit">Débito</option></select></label>
        <label>Horas<input name="hours" placeholder="Ex.: 02:30 ou 2,5" required></label>
        <label>Motivo<input name="reason" placeholder="Ex.: pagamento, compensação, ajuste" required></label>
        <label class="span-2">Observações<textarea name="notes"></textarea></label>
        <button class="button primary span-2">Lançar ajuste</button>
      </form>
    </section>
    <?php else: ?>
      <section class="panel section-panel"><div class="alert info">Os ajustes manuais desta competência estão bloqueados até que o mês seja reaberto.</div></section>
    <?php endif; ?>
  <?php endif; ?>

  <section class="panel table-wrap">
    <div class="panel-head"><h2>Extrato diário</h2></div>
    <table class="directory-table">
      <thead><tr><th>Data</th><th>Registros</th><th>Previsto</th><th>Trabalhado</th><th>Noturno</th><th>Hora reduzida</th><th>Saldo</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($result['days'] as $day): ?>
          <tr>
            <td><?= date_br($day['date']) ?></td>
            <td><?php foreach ($day['entries'] as $entry): ?><?= e(substr((string)$entry['entry_time'], 0, 5)) ?> <?= e(display_text($entry['direction'])) ?><br><?php endforeach; ?><?php if (!$day['entries']): ?><span class="muted">Sem registros</span><?php endif; ?></td>
            <td><?= minutes_to_time($day['expected']) ?></td>
            <td><?= minutes_to_time($day['worked']) ?></td>
            <td><?= ($day['shift_code'] ?? '') === 'noturno' ? minutes_to_time((int)($day['night_minutes'] ?? 0)) : '-' ?></td>
            <td><?= ($day['shift_code'] ?? '') === 'noturno' ? minutes_to_time((int)($day['night_reduced_minutes'] ?? 0)) : '-' ?></td>
            <td class="day-total"><?= e(time_bank_result_label($day)) ?><?php if ($day['provisional_balance'] !== null): ?><br><small>Provisório</small><?php endif; ?></td>
            <td><span class="status"><?= e(display_text($day['status'])) ?></span><?php if (!empty($day['issue'])): ?><br><small class="muted"><?= e($day['issue']) ?></small><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section class="panel table-wrap">
    <div class="panel-head"><h2>Ajustes manuais</h2></div>
    <table class="directory-table">
      <thead><tr><th>Data</th><th>Horas</th><th>Motivo</th><th>Observações</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($result['adjustments'] as $adjustment): ?>
          <tr>
            <td><?= date_br($adjustment['adjustment_date']) ?></td>
            <td><?= minutes_to_time((int)$adjustment['minutes']) ?></td>
            <td><?= e($adjustment['reason']) ?></td>
            <td><?= e($adjustment['notes']) ?></td>
            <td class="actions"><?php if (can_manage()): ?><form method="post" action="<?= url('time_adjustment_delete') ?>" onsubmit="return confirm('Apagar este ajuste?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $adjustment['id'] ?>"><input type="hidden" name="employee_id" value="<?= e($employeeId) ?>"><input type="hidden" name="start_date" value="<?= e($start) ?>"><input type="hidden" name="end_date" value="<?= e($end) ?>"><button class="link-button">Apagar</button></form><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$result['adjustments']): ?><tr><td colspan="5">Nenhum ajuste manual no período.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>
