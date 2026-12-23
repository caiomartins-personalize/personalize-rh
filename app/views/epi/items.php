<section class="panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Itens cadastrados</h2>
    </div>
    <a class="button primary" href="<?= url('epi_item_form') ?>">Novo item de ficha</a>
  </div>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Nome</th>
        <th>Tipo</th>
        <th>CA</th>
        <th>Validade</th>
        <th>Tamanho/Opção</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['name']) ?></td>
          <td><?= e(ficha_type_label($item['item_type'] ?? 'epi')) ?></td>
          <td><?= e($item['ca']) ?></td>
          <td><?= $item['validity_months'] !== null && $item['validity_months'] !== '' ? e($item['validity_months']) . ' meses' : 'Indeterminada' ?></td>
          <td><?= e($item['size_option']) ?></td>
          <td><?= (int)$item['active'] ? 'Ativo' : 'Inativo' ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('epi_item_form', ['id' => $item['id']]) ?>">Editar</a>
            <form method="post" action="<?= url('epi_item_delete') ?>" onsubmit="return confirm('Apagar este item?')">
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
