<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$type['id'] > 0 ? 'Editar tipo de abono' : 'Novo tipo de abono' ?></h2>
  </div>

  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$type['id'] ?>">

    <label>Nome
      <input name="name" placeholder="Nome do abono" value="<?= e($type['name']) ?>" required>
    </label>

    <label><span>Status ativo</span><input class="check-input" type="checkbox" name="active" <?= !(int)$type['id'] || (int)$type['active'] ? 'checked' : '' ?>></label>

    <label class="span-2">Descrição
      <textarea name="description"><?= e($type['description']) ?></textarea>
    </label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('absence_types') ?>">Voltar</a>
      <button class="button primary"><?= (int)$type['id'] > 0 ? 'Salvar tipo de abono' : 'Cadastrar tipo de abono' ?></button>
    </div>
  </form>
</section>
