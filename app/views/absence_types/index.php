<section class="panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Motivos cadastrados</h2>
    </div>
    <a class="button primary" href="<?= url('absence_type_form') ?>">Novo tipo de abono</a>
  </div>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Nome</th>
        <th>Status</th>
        <th>Descrição</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($types as $type): ?>
        <tr>
          <td><?= e($type['name']) ?></td>
          <td><?= (int)$type['active'] ? 'Ativo' : 'Inativo' ?></td>
          <td><?= e($type['description'] ?? '-') ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('absence_type_form', ['id' => $type['id']]) ?>">Editar</a>
            <form method="post" action="<?= url('absence_type_delete') ?>" onsubmit="return confirm('Apagar este tipo de abono?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$type['id'] ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
