<section class="panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Modelos cadastrados</h2>
    </div>
    <a class="button primary" href="<?= url('warning_template_form') ?>">Novo modelo</a>
  </div>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Modelo</th>
        <th>Status</th>
        <th>Texto base</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($templates as $template): ?>
        <tr>
          <td><?= e($template['title']) ?></td>
          <td><?= (int)$template['active'] ? 'Ativo' : 'Inativo' ?></td>
          <td><?= e(mb_strimwidth(strip_tags((string)$template['body']), 0, 90, '...')) ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('warning_template_form', ['id' => $template['id']]) ?>">Editar</a>
            <form method="post" action="<?= url('warning_template_delete') ?>" onsubmit="return confirm('Apagar este modelo?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$template['id'] ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
