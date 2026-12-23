<form method="post" class="panel">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($schedule['id']) ?>">
  <div class="form-grid compact">
    <label>Nome da jornada<input name="name" required value="<?= e($schedule['name']) ?>"></label>
    <label>Tipo de jornada
      <select name="schedule_type" data-schedule-type>
        <option value="semanal" <?= selected($schedule['schedule_type'] ?? 'semanal', 'semanal') ?>>Semanal</option>
        <option value="doze_por_trinta_e_seis" <?= selected($schedule['schedule_type'] ?? '', 'doze_por_trinta_e_seis') ?>>12x36</option>
      </select>
    </label>
    <label>Tolerância de atraso em minutos<input name="late_tolerance_minutes" type="number" min="0" value="<?= e($schedule['late_tolerance_minutes']) ?>"></label>
    <label>Tolerância para hora extra em minutos<input name="extra_tolerance_minutes" type="number" min="0" value="<?= e($schedule['extra_tolerance_minutes']) ?>"></label>
  </div>
  <section class="form-grid compact" data-schedule-12x36 <?= ($schedule['schedule_type'] ?? 'semanal') === 'doze_por_trinta_e_seis' ? '' : 'hidden' ?>>
    <label>Turno 12x36
      <select name="shift_code">
        <option value="">Selecione</option>
        <option value="diurno" <?= selected($schedule['shift_code'] ?? '', 'diurno') ?>>Diurno: 07:00 às 19:00</option>
        <option value="noturno" <?= selected($schedule['shift_code'] ?? '', 'noturno') ?>>Noturno: 19:00 às 07:00</option>
      </select>
    </label>
    <label>Início do intervalo<input name="shift_break_start" type="time" value="<?= e(substr((string)($schedule['shift_break_start'] ?? ''), 0, 5)) ?>"></label>
    <label>Fim do intervalo<input name="shift_break_end" type="time" value="<?= e(substr((string)($schedule['shift_break_end'] ?? ''), 0, 5)) ?>"></label>
    <p class="muted span-2">O intervalo de uma hora é descontado. O turno é definido como 07:00–19:00 ou 19:00–07:00.</p>
  </section>
  <div class="table-wrap" data-schedule-weekly <?= ($schedule['schedule_type'] ?? 'semanal') === 'semanal' ? '' : 'hidden' ?>>
    <table>
      <thead><tr><th>Dia</th><th>Trabalha</th><th>Entrada</th><th>Tem pausa</th><th>Início intervalo</th><th>Fim intervalo</th><th>Saída</th></tr></thead>
      <tbody>
        <?php foreach ($weekdays as $weekday => $label): ?>
          <tr>
            <td><?= e($label) ?></td>
            <td><input class="check-input" type="checkbox" name="is_workday[<?= $weekday ?>]" value="1" <?= (int)($days[$weekday]['is_workday'] ?? 0) ? 'checked' : '' ?>></td>
            <td><input type="time" name="start_time[<?= $weekday ?>]" value="<?= e(substr((string)($days[$weekday]['start_time'] ?? ''), 0, 5)) ?>"></td>
            <td><input class="check-input" type="checkbox" name="has_break[<?= $weekday ?>]" value="1" <?= (int)($days[$weekday]['has_break'] ?? 0) ? 'checked' : '' ?>></td>
            <td><input type="time" name="break_start[<?= $weekday ?>]" value="<?= e(substr((string)($days[$weekday]['break_start'] ?? ''), 0, 5)) ?>"></td>
            <td><input type="time" name="break_end[<?= $weekday ?>]" value="<?= e(substr((string)($days[$weekday]['break_end'] ?? ''), 0, 5)) ?>"></td>
            <td><input type="time" name="end_time[<?= $weekday ?>]" value="<?= e(substr((string)($days[$weekday]['end_time'] ?? ''), 0, 5)) ?>"></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="form-actions">
    <a class="button" href="<?= url('schedules') ?>">Voltar</a>
    <button class="button primary">Salvar jornada</button>
  </div>
</form>
