<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$item['id'] > 0 ? 'Editar item de holerite' : 'Novo item de holerite' ?></h2>
  </div>

  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

    <label>Nome
      <input name="name" placeholder="Nome do item" required value="<?= e($item['name']) ?>">
    </label>

    <label>Tipo
      <select name="kind">
        <option value="provento" <?= selected($item['kind'], 'provento') ?>>Provento</option>
        <option value="desconto" <?= selected($item['kind'], 'desconto') ?>>Desconto</option>
      </select>
    </label>

    <label>Valor padrão
      <input name="default_value" type="number" step="0.01" value="<?= e($item['default_value']) ?>">
    </label>

    <label><span>Status ativo</span><input class="check-input" type="checkbox" name="active" <?= !(int)$item['id'] || (int)$item['active'] ? 'checked' : '' ?>></label>

    <label class="span-2">Descrição
      <textarea name="description"><?= e($item['description']) ?></textarea>
    </label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('payroll_items') ?>">Voltar</a>
      <button class="button primary"><?= (int)$item['id'] > 0 ? 'Salvar item' : 'Cadastrar item' ?></button>
    </div>
  </form>
</section>
