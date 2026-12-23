<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($doc['id']) ?>">
  <input type="hidden" name="employee_id" value="<?= e($doc['employee_id']) ?>">
  <label>Título<input name="title" value="<?= e($doc['title']) ?>" required></label>
  <label>Tipo<select name="type"><option <?= selected($doc['type'], 'Contrato') ?>>Contrato</option><option <?= selected($doc['type'], 'RG/CPF') ?>>RG/CPF</option><option <?= selected($doc['type'], 'CNH') ?>>CNH</option><option <?= selected($doc['type'], 'Atestado') ?>>Atestado</option><option <?= selected($doc['type'], 'Exame') ?>>Exame</option><option <?= selected($doc['type'], 'Certificado') ?>>Certificado</option><option <?= selected($doc['type'], 'Outros') ?>>Outros</option></select></label>
  <label class="span-2">Observações<textarea name="notes"><?= e($doc['notes']) ?></textarea></label>
  <div class="form-actions span-2"><a class="button" href="<?= url('documents', ['employee_id'=>$doc['employee_id']]) ?>">Voltar</a><button class="button primary">Salvar documento</button></div>
</form>
