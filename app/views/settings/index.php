<section class="panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Cadastros de referência</h2>
    </div>
    <div class="button-row">
      <a class="button secondary" href="<?= url('setting_form', ['type' => 'department']) ?>">Novo setor</a>
      <a class="button primary" href="<?= url('setting_form', ['type' => 'job']) ?>">Novo cargo</a>
    </div>
  </div>
</section>

<div class="two-columns">
  <section class="panel table-wrap">
    <div class="panel-head">
      <h3>Setores</h3>
    </div>
    <table class="directory-table">
      <thead>
        <tr>
          <th>Nome</th>
          <th>Descrição</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($departments as $item): ?>
          <tr>
            <td><?= e($item['name']) ?></td>
            <td><?= e($item['description'] ?? '-') ?></td>
            <td class="actions">
              <a class="button small info" href="<?= url('setting_form', ['type' => 'department', 'id' => $item['id']]) ?>">Editar</a>
              <form method="post" action="<?= url('setting_delete') ?>" onsubmit="return confirm('Apagar este setor?')">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="department">
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <button class="link-button">Apagar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section class="panel table-wrap">
    <div class="panel-head">
      <h3>Cargos</h3>
    </div>
    <table class="directory-table">
      <thead>
        <tr>
          <th>Nome</th>
          <th>Descrição</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($jobs as $item): ?>
          <tr>
            <td><?= e($item['name']) ?></td>
            <td><?= e($item['description'] ?? '-') ?></td>
            <td class="actions">
              <a class="button small info" href="<?= url('setting_form', ['type' => 'job', 'id' => $item['id']]) ?>">Editar</a>
              <form method="post" action="<?= url('setting_delete') ?>" onsubmit="return confirm('Apagar este cargo?')">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="job">
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <button class="link-button">Apagar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>
