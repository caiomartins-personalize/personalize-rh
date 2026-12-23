<form method="post" action="<?= url('employee_save') ?>" enctype="multipart/form-data" class="panel form-grid">
  <?php if (!empty($error)): ?><div class="alert danger span-2"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($employee['id']) ?>">

  <label class="span-2">Foto do funcionário
    <small>Formatos aceitos: JPG, PNG ou WEBP.</small>
    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($employee['photo_path'])): ?><img class="employee-photo-preview" src="<?= e(asset_url($employee['photo_path'])) ?>" alt="Foto do funcionário"><?php endif; ?>
  </label>

  <label>Código do relógio de ponto<input name="employee_code" value="<?= e($employee['employee_code'] ?? '') ?>" placeholder="Ex.: 1"></label>
  <label>Nome completo<input name="full_name" required value="<?= e($employee['full_name']) ?>"></label>
  <label>CPF<input name="cpf" required value="<?= e($employee['cpf']) ?>"></label>
  <label>RG<input name="rg" value="<?= e($employee['rg']) ?>"></label>
  <label>Data de nascimento<input name="birth_date" type="date" value="<?= e($employee['birth_date']) ?>"></label>
  <label>Telefone<input name="phone" value="<?= e($employee['phone']) ?>"></label>
  <label>E-mail<input name="email" type="email" value="<?= e($employee['email']) ?>"></label>
  <label>Cargo
    <select name="job_id"><option value="">Selecione</option>
      <?php foreach ($jobs as $job): ?><option value="<?= $job['id'] ?>" <?= selected($employee['job_id'], $job['id']) ?>><?= e($job['name']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Setor
    <select name="department_id"><option value="">Selecione</option>
      <?php foreach ($departments as $department): ?><option value="<?= $department['id'] ?>" <?= selected($employee['department_id'], $department['id']) ?>><?= e($department['name']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <?php if ($currentSchedule): ?>
    <label>Jornada vigente
      <input value="<?= e($currentSchedule['schedule']['name'] ?? 'Jornada padrão') ?>" readonly>
    </label>
    <?php if (is_time_bank_manager()): ?>
      <div class="form-actions"><a class="button" href="<?= e(url('employee_schedule', ['id' => $employee['id']])) ?>">Vigências da jornada</a></div>
    <?php endif; ?>
  <?php else: ?>
  <label>Jornada
    <select name="schedule_id" data-employee-schedule><option value="">Jornada padrão</option>
      <?php foreach ($schedules as $schedule): ?><option value="<?= $schedule['id'] ?>" data-schedule-type="<?= e($schedule['schedule_type'] ?? 'semanal') ?>" <?= selected($employee['schedule_id'] ?? '', $schedule['id']) ?>><?= e($schedule['name']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label data-schedule-start-date <?= !empty($employee['schedule_start_date']) ? '' : 'hidden' ?>>Início da escala 12x36<input name="schedule_start_date" type="date" value="<?= e($employee['schedule_start_date'] ?? '') ?>"><small>Data do primeiro plantão.</small></label>
  <?php endif; ?>
  <label>Admissão<input name="admission_date" type="date" value="<?= e($employee['admission_date']) ?>"></label>
  <label>Tipo de contrato<input name="contract_type" value="<?= e($employee['contract_type']) ?>"></label>
  <label>Salário base<input name="base_salary" type="number" step="0.01" value="<?= e($employee['base_salary']) ?>"></label>
  <label>Status
    <select name="status">
      <option value="ativo" <?= selected($employee['status'], 'ativo') ?>>Ativo</option>
      <option value="afastado" <?= selected($employee['status'], 'afastado') ?>>Afastado</option>
      <option value="desligado" <?= selected($employee['status'], 'desligado') ?>>Desligado</option>
    </select>
  </label>
  <label>PIS/PASEP<input name="pis" value="<?= e($employee['pis']) ?>"></label>
  <label>CTPS<input name="ctps" value="<?= e($employee['ctps']) ?>"></label>
  <label class="span-2">Endereço<textarea name="address"><?= e($employee['address']) ?></textarea></label>
  <label class="span-2">Dados bancários<textarea name="bank_info"><?= e($employee['bank_info']) ?></textarea></label>
  <label class="span-2">Contato de emergência<input name="emergency_contact" value="<?= e($employee['emergency_contact']) ?>"></label>
  <label class="span-2">Observações internas<textarea name="internal_notes"><?= e($employee['internal_notes']) ?></textarea></label>
  <div class="form-actions span-2">
    <a class="button" href="<?= url('employees') ?>">Voltar</a>
    <?php if (!empty($employee['id'])): ?><a class="button info" target="_blank" href="<?= url('employee_print', ['id' => $employee['id']]) ?>">Imprimir ficha</a><?php endif; ?>
    <button class="button primary" type="submit">Salvar funcionário</button>
  </div>
</form>
