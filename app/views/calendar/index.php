<section class="panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Datas cadastradas</h2>
    </div>
    <a class="button primary" href="<?= url('calendar_form') ?>">Nova data</a>
  </div>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Data</th>
        <th>Tipo</th>
        <th>Título</th>
        <th>Observações</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($events as $event): ?>
        <tr>
          <td><?= date_br($event['event_date']) ?></td>
          <td><?= e(display_text($event['type'])) ?></td>
          <td><?= e($event['title']) ?></td>
          <td><?= e($event['notes']) ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('calendar_form', ['id' => $event['id']]) ?>">Editar</a>
            <form method="post" action="<?= url('calendar_delete') ?>" onsubmit="return confirm('Apagar esta data?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
