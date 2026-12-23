<?php if (can_manage()): ?>
  <section class="panel">
    <div class="panel-head">
      <h2>Pendências e prazos</h2>
      <a class="button primary" href="<?= e(url('employee_form')) ?>">Novo funcionário</a>
    </div>
    <div class="task-grid">
      <?php foreach ($tasks as $task): ?>
        <a class="task-link" href="<?= e($task['href']) ?>">
          <span><?= e($task['label']) ?></span>
          <strong><?= (int)$task['total'] ?></strong>
          <small><?= e($task['detail']) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <ul class="dashboard-totals">
    <?php foreach ($totals as $label => $total): ?><li><?= e($label) ?> <strong><?= (int)$total ?></strong></li><?php endforeach; ?>
  </ul>
<?php else: ?>
  <section class="panel">
    <h2>Meus acessos</h2>
    <div class="profile-tabs">
      <a class="button" href="<?= e(url('documents')) ?>">Meus documentos</a>
      <a class="button" href="<?= e(url('time_entries')) ?>">Banco de horas</a>
      <a class="button" href="<?= e(url('payslips')) ?>">Meus holerites</a>
    </div>
  </section>
<?php endif; ?>
