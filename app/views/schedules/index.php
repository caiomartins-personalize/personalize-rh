<section class="panel">
  <div class="panel-head">
    <h2>Jornadas de trabalho</h2>
    <a class="button primary" href="<?= url('schedule_form') ?>">Nova jornada</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nome</th><th>Tolerância atraso</th><th>Tolerância extra</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($schedules as $schedule): ?>
          <tr>
            <td><?= e($schedule['name']) ?></td>
            <td><?= (int)$schedule['late_tolerance_minutes'] ?> min</td>
            <td><?= (int)$schedule['extra_tolerance_minutes'] ?> min</td>
            <td class="actions">
              <a href="<?= url('schedule_form', ['id' => $schedule['id']]) ?>">Editar</a>
              <form method="post" action="<?= url('schedule_delete') ?>" onsubmit="return confirm('Apagar esta jornada? Funcionários vinculados ficarão sem jornada.')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                <button class="link-button">Apagar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
