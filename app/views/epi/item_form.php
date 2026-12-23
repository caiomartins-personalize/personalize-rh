<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$item['id'] > 0 ? 'Editar item de ficha' : 'Novo item de ficha' ?></h2>
  </div>

  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

    <label>Nome do item
      <input name="name" required value="<?= e($item['name']) ?>">
    </label>

    <label>Tipo
      <select name="item_type">
        <option value="epi" <?= selected($item['item_type'] ?? 'epi', 'epi') ?>>EPI</option>
        <option value="epc" <?= selected($item['item_type'] ?? '', 'epc') ?>>EPC</option>
        <option value="equipamento_individual" <?= selected($item['item_type'] ?? '', 'equipamento_individual') ?>>Equipamento Individual</option>
      </select>
    </label>

    <label>CA
      <input name="ca" value="<?= e($item['ca']) ?>">
    </label>

    <label>Validade em meses
      <input type="number" name="validity_months" min="0" value="<?= e($item['validity_months']) ?>">
    </label>

    <label>Tamanho/Opção
      <input name="size_option" value="<?= e($item['size_option']) ?>">
    </label>

    <label><span>Status ativo</span><input class="check-input" type="checkbox" name="active" <?= !(int)$item['id'] || (int)$item['active'] ? 'checked' : '' ?>></label>

    <label class="span-2">Observações
      <textarea name="notes"><?= e($item['notes']) ?></textarea>
    </label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('epi_items') ?>">Voltar</a>
      <button class="button primary"><?= (int)$item['id'] > 0 ? 'Salvar item' : 'Cadastrar item' ?></button>
    </div>
  </form>
</section>
