<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$template['id'] > 0 ? 'Editar modelo de advertência' : 'Novo modelo de advertência' ?></h2>
  </div>

  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$template['id'] ?>">

    <label class="span-2">Nome do modelo
      <input name="title" value="<?= e($template['title']) ?>" required>
    </label>

    <label><span>Status ativo</span><input class="check-input" type="checkbox" name="active" <?= !(int)$template['id'] || (int)$template['active'] ? 'checked' : '' ?>></label>

    <label class="span-2">Texto do modelo
      <small>Variáveis: {funcionario}, {cpf}, {cargo}, {setor}, {data_ocorrencia}, {motivo}, {descricao}, {empresa}</small>
      <textarea name="body" required><?= e($template['body']) ?></textarea>
    </label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('warning_templates') ?>">Voltar</a>
      <button class="button primary"><?= (int)$template['id'] > 0 ? 'Salvar modelo' : 'Criar modelo' ?></button>
    </div>
  </form>
</section>
