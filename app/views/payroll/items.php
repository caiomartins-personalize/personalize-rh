<section class="panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Itens cadastrados</h2>
    </div>
    <a class="button primary" href="<?= url('payroll_item_form') ?>">Novo item</a>
  </div>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Item</th>
        <th>Tipo</th>
        <th>Valor padrão</th>
        <th>Status</th>
        <th>Descrição</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['name']) ?></td>
          <td><?= e(display_text($item['kind'])) ?></td>
          <td><?= money_br($item['default_value']) ?></td>
          <td><?= (int)$item['active'] ? 'Ativo' : 'Inativo' ?></td>
          <td><?= e($item['description'] ?? '-') ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('payroll_item_form', ['id' => $item['id']]) ?>">Editar</a>
            <form method="post" action="<?= url('payroll_item_delete') ?>" onsubmit="return confirm('Apagar este item de holerite?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
