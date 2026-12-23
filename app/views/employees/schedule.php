<section class="panel">
  <div class="panel-head"><h2><?= e($employee['full_name']) ?></h2><a class="button" href="<?= e(url('employee_form', ['id' => $employee['id']])) ?>">Voltar</a></div>
  <form method="post" class="form-grid compact">
    <?= csrf_field() ?>
    <?php if ($error): ?><p class="alert danger span-2" role="alert"><?= e($error) ?></p><?php endif; ?>
    <label>Nova jornada
      <select name="schedule_id" required data-employee-schedule>
        <option value="">Selecione</option>
        <?php foreach ($schedules as $schedule): ?>
          <option value="<?= (int)$schedule['id'] ?>" data-schedule-type="<?= e($schedule['schedule_type']) ?>" <?= selected($form['schedule_id'], $schedule['id']) ?>><?= e($schedule['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Vigência a partir de<input type="date" name="effective_from" required value="<?= e($form['effective_from']) ?>"></label>
    <label data-schedule-start-date>Primeiro plantão (12×36)<input type="date" name="cycle_start" value="<?= e($form['cycle_start']) ?>"></label>
    <label>Motivo<input name="reason" required maxlength="255" value="<?= e($form['reason']) ?>"></label>
    <div class="form-actions span-2">
      <button class="button" name="action" value="preview">Visualizar semana</button>
      <?php if ($preview): ?><button class="button primary" name="action" value="save">Registrar vigência</button><?php endif; ?>
    </div>
  </form>
</section>
<?php if ($preview): ?>
  <section class="panel table-wrap">
    <h2>Semana da mudança · <?= e(minutes_to_time($preview['total'])) ?> previstas</h2>
    <?php foreach ($preview['alerts'] as $warning): ?><p class="alert warning"><?= e($warning) ?></p><?php endforeach; ?>
    <table>
      <thead><tr><th>Dia</th><th>Jornada</th><th>Carga prevista</th></tr></thead>
      <tbody>
      <?php foreach ($preview['days'] as $day): ?>
        <tr><td><?= e(date_br($day['date'])) ?></td><td><?= e($day['name']) ?></td><td><?= e(minutes_to_time($day['minutes'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>
<section class="panel table-wrap">
  <h2>Histórico de vigências</h2>
  <table>
    <thead><tr><th>Início</th><th>Jornada</th><th>Primeiro plantão</th><th>Motivo</th><th>Responsável</th><th>Registrado em</th></tr></thead>
    <tbody>
    <?php foreach ($history as $assignment): ?>
      <tr>
        <td><?= e($assignment['effective_from'] === '1000-01-01' ? 'Legado' : date_br($assignment['effective_from'])) ?></td>
        <td><?= e($assignment['schedule']['name'] ?? 'Jornada padrão') ?></td>
        <td><?= e(date_br($assignment['cycle_start'])) ?></td>
        <td><?= e($assignment['reason']) ?></td>
        <td><?= e($assignment['author'] ?? '-') ?></td>
        <td><?= e(isset($assignment['created_at']) ? date('d/m/Y H:i', strtotime($assignment['created_at'])) : '-') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
