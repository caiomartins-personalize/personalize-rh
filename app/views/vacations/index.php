<section class="panel">
  <div class="panel-head">
    <?php if ($upcoming): ?>
      <div class="profile-tabs"><span class="filter-pill">Férias próximas · até <?= e(date_br($upcomingEnd)) ?></span>
        <a class="button" href="<?= e(url('vacations', ['year' => $year, 'employee_id' => $employeeId])) ?>">Visão anual</a>
      </div>
    <?php else: ?>
    <form method="get" class="inline-form">
      <input type="hidden" name="page" value="vacations">
      <?php if ($employeeId): ?><input type="hidden" name="employee_id" value="<?= $employeeId ?>"><?php endif; ?>
      <input type="number" name="year" aria-label="Ano" value="<?= e($year) ?>" min="2020" max="2100">
      <button class="button info">Ver ano</button>
    </form>
    <?php endif; ?>
    <?php if (in_array(current_user()['role'], ['diretor','gerente'], true)): ?><a class="button primary" href="<?= url('vacation_form') ?>">Programar férias</a><?php endif; ?>
  </div>
  <?php if (!$upcoming): ?>
  <div class="year-calendar">
    <?php for ($month = 1; $month <= 12; $month++): ?>
      <?php $isCurrentMonth = $year === (int)date('Y') && $month === (int)date('n'); ?>
      <article class="month-card<?= $isCurrentMonth ? ' is-current' : '' ?>">
        <h3><?= sprintf('%02d/%04d', $month, $year) ?> <?php if ($isCurrentMonth): ?><span>Mês atual</span><?php endif; ?></h3>
        <?php foreach ($vacations as $vacation): ?>
          <?php
            $monthStart = sprintf('%04d-%02d-01', $year, $month);
            $monthEnd = date('Y-m-t', strtotime($monthStart));
            $visible = $vacation['start_date'] <= $monthEnd && $vacation['end_date'] >= $monthStart;
          ?>
          <?php if ($visible): ?>
            <div class="calendar-event" style="border-left-color: <?= e($employeeColors[$vacation['employee_id']]) ?>">
              <strong><?= e($vacation['full_name']) ?></strong>
              <span><?= date_br($vacation['start_date']) ?> até <?= date_br($vacation['end_date']) ?></span>
              <em><?= e(display_text($vacation['status'])) ?></em>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </article>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</section>

<section class="panel table-wrap">
  <table>
    <thead><tr><th>Funcionário</th><th>Período</th><th>Status</th><th>Observações</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($vacations as $vacation): ?>
        <tr>
          <td><?= e($vacation['full_name']) ?></td>
          <td><?= date_br($vacation['start_date']) ?> até <?= date_br($vacation['end_date']) ?></td>
          <td><span class="status"><?= e(display_text($vacation['status'])) ?></span></td>
          <td><?= e($vacation['notes']) ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('vacation_form', ['id' => $vacation['id']]) ?>">Editar</a>
            <form method="post" action="<?= url('vacation_delete') ?>" onsubmit="return confirm('Apagar este registro de férias?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $vacation['id'] ?>"><button class="link-button">Apagar</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$vacations): ?><tr><td colspan="5">Nenhum período de férias encontrado nesta consulta.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
