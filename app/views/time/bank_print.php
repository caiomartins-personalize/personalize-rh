<?php
$companyName = setting('company_name', config('app_name', 'Personalize')) ?: config('app_name', 'Personalize');
$period = date_br($start) . ' até ' . date_br($end);
$printStatus = static function (?string $status): string {
    if (!$status) {
        return '-';
    }
    if (str_starts_with($status, 'justificado:')) {
        return 'Justificado: ' . trim(substr($status, strlen('justificado:')));
    }
    return display_text($status);
};
$entriesLabel = static function (array $entries): string {
    if (!$entries) {
        return '-';
    }
    $items = [];
    foreach ($entries as $entry) {
        $items[] = substr((string)$entry['entry_time'], 0, 5);
    }
    return implode(' | ', $items);
};
?>

<section class="print-actions">
  <button class="button primary" type="button" onclick="window.print()">Imprimir</button>
  <a class="button" href="<?= url('time_bank', ['employee_id' => $employeeId, 'start_date' => $start, 'end_date' => $end]) ?>">Voltar</a>
</section>

<section class="time-bank-print-sheet">
  <header class="time-bank-print-header">
    <div>
      <?php if (setting('print_logo_path')): ?>
        <img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="<?= e($companyName) ?>">
      <?php else: ?>
        <strong><?= e($companyName) ?></strong>
      <?php endif; ?>
      <span>Sistema RH</span>
    </div>
    <div>
      <h2>Relatório de banco de horas</h2>
      <p>Período: <?= e($period) ?></p>
    </div>
  </header>

  <section class="time-bank-print-employee">
    <p><strong>Funcionário:</strong> <?= e($employee['full_name']) ?></p>
    <p><strong>Cargo:</strong> <?= e($employee['job_name'] ?? '-') ?></p>
    <p><strong>Setor:</strong> <?= e($employee['department_name'] ?? '-') ?></p>
    <p><strong>CPF:</strong> <?= e($employee['cpf'] ?? '-') ?></p>
  </section>

  <section class="time-bank-print-summary">
    <div><span><?= $isFullCompetence ? 'Saldo acumulado' : 'Saldo do período' ?></span><strong><?= minutes_to_time($isFullCompetence ? $accumulatedBalance : $result['final_balance']) ?></strong></div>
  </section>

  <section class="time-bank-print-table-wrap">
    <h3>Extrato diário</h3>
    <table class="time-bank-print-table">
      <thead>
        <tr>
          <th>Data</th>
          <th>Batidas</th>
          <th>Previsto</th>
          <th>Trabalhado</th>
          <th>Noturno</th>
          <th>Reduzida</th>
          <th>Saldo</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($result['days'] as $day): ?>
          <tr>
            <td><?= date_br($day['date']) ?></td>
            <td><?= e($entriesLabel($day['entries'])) ?></td>
            <td><?= minutes_to_time($day['expected']) ?></td>
            <td><?= minutes_to_time($day['worked']) ?></td>
            <td><?= ($day['shift_code'] ?? '') === 'noturno' ? minutes_to_time((int)($day['night_minutes'] ?? 0)) : '-' ?></td>
            <td><?= ($day['shift_code'] ?? '') === 'noturno' ? minutes_to_time((int)($day['night_reduced_minutes'] ?? 0)) : '-' ?></td>
            <td><strong><?= e(time_bank_result_label($day)) ?></strong><?php if ($day['provisional_balance'] !== null): ?><br><small>Provisório</small><?php endif; ?></td>
            <td><?= e($printStatus($day['status'])) ?><?php if (!empty($day['issue'])): ?><br><small><?= e($day['issue']) ?></small><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section class="time-bank-print-adjustments">
    <h3>Ajustes manuais</h3>
    <?php if ($result['adjustments']): ?>
      <table class="time-bank-print-table adjustments">
        <thead><tr><th>Data</th><th>Horas</th><th>Motivo</th><th>Observações</th></tr></thead>
        <tbody>
          <?php foreach ($result['adjustments'] as $adjustment): ?>
            <tr>
              <td><?= date_br($adjustment['adjustment_date']) ?></td>
              <td><?= minutes_to_time((int)$adjustment['minutes']) ?></td>
              <td><?= e($adjustment['reason']) ?></td>
              <td><?= e($adjustment['notes']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p>Nenhum ajuste manual no período.</p>
    <?php endif; ?>
  </section>

  <footer class="time-bank-print-footer">
    <p>Documento emitido em <?= date('d/m/Y') ?>.</p>
    <div class="signature-grid">
      <div class="signature">Assinatura do funcionário<span>Nome: <?= e($employee['full_name']) ?></span></div>
      <div class="signature">Assinatura do RH<span><?= e($companyName) ?></span></div>
    </div>
  </footer>
</section>
