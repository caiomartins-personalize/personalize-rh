<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$item['id'] > 0 ? 'Editar ' . ucfirst($label) : 'Novo ' . ucfirst($label) ?></h2>
  </div>

  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
    <input type="hidden" name="type" value="<?= e($type) ?>">

    <label class="span-2"><?= ucfirst($label) ?>
      <input name="name" value="<?= e($item['name']) ?>" required>
    </label>

    <label class="span-2">Descrição
      <textarea name="description" rows="5" placeholder="Detalhes para ajudar na identificação deste <?= e($label) ?>."><?= e($item['description'] ?? '') ?></textarea>
    </label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('settings') ?>">Voltar</a>
      <button class="button primary"><?= (int)$item['id'] > 0 ? 'Salvar ' . ucfirst($label) : 'Criar ' . ucfirst($label) ?></button>
    </div>
  </form>
</section>
