<section class="panel">
  <div class="panel-head">
    <div>
      <h2><?= e($employee['full_name']) ?></h2>
      <span class="status <?= e($employee['status']) ?>"><?= e(display_text($employee['status'])) ?></span>
    </div>
    <a class="button" href="<?= e(url('employees')) ?>">Funcionários</a>
  </div>
  <nav class="profile-tabs" aria-label="Seções da ficha">
    <?php foreach ($tabs as $key => $label): ?>
      <a class="button small" <?= $key === $tab ? 'aria-current="page"' : '' ?> href="<?= e(url('employee_profile', ['id' => $employeeId, 'tab' => $key])) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</section>
<section class="panel">
  <h2><?= e($tabs[$tab]) ?></h2>
  <?php if ($tab === 'dados'): ?>
    <dl class="profile-data">
      <div><dt>Cargo</dt><dd><?= e($employee['job_name'] ?? '—') ?></dd></div>
      <div><dt>Setor</dt><dd><?= e($employee['department_name'] ?? '—') ?></dd></div>
      <div><dt>Código do relógio</dt><dd><?= e($employee['employee_code'] ?? '—') ?></dd></div>
      <div><dt>Admissão</dt><dd><?= e(date_br($employee['admission_date'])) ?></dd></div>
    </dl>
    <div class="profile-tabs">
      <a class="button info" href="<?= e(url('employee_form', ['id' => $employeeId])) ?>">Editar cadastro</a>
      <a class="button" href="<?= e(url('employee_print', ['id' => $employeeId])) ?>">Imprimir ficha</a>
    </div>
  <?php else: ?>
    <div class="profile-tabs">
      <?php foreach ($shortcuts[$tab] as $label => $href): ?><a class="button" href="<?= e($href) ?>"><?= e($label) ?></a><?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
