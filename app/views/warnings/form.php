<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$warning['employee_id']) {
        $selectedEmployee = $employee;
        break;
    }
}
?>

<form method="post" class="panel form-grid">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($warning['id']) ?>">

  <div class="filter-block span-2">
    <label>Funcionário</label>
    <div class="smart-combobox" data-combobox>
      <input type="hidden" name="employee_id" value="<?= e($warning['employee_id'] ?: '') ?>" data-combobox-value>
      <input
        type="text"
        value="<?= e($selectedEmployee['full_name'] ?? '') ?>"
        placeholder="Digite o nome, CPF ou código do funcionário"
        autocomplete="off"
        data-combobox-input
        required
      >
      <div class="smart-combobox-list hidden" data-combobox-list>
        <?php foreach ($employees as $employee): ?>
          <button
            class="smart-combobox-option"
            type="button"
            data-combobox-option
            data-value="<?= (int)$employee['id'] ?>"
            data-label="<?= e($employee['full_name']) ?>"
            data-search="<?= e(strtolower(trim($employee['full_name'] . ' ' . ($employee['cpf'] ?? '') . ' ' . ($employee['employee_code'] ?? '')))) ?>"
          >
            <strong><?= e($employee['full_name']) ?></strong>
            <span><?= e(($employee['employee_code'] ?: '--') . ' â€¢ ' . ($employee['cpf'] ?: 'Sem CPF')) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <label>Modelo<select name="template_id" data-warning-template-select><option value="">Sem modelo</option><?php foreach ($templates as $template): ?><option value="<?= $template['id'] ?>" <?= selected($warning['template_id'], $template['id']) ?>><?= e($template['title']) ?></option><?php endforeach; ?></select></label>
  <label>Data<input type="date" name="warning_date" value="<?= e($warning['warning_date']) ?>" required></label>
  <label>Status<select name="status"><option value="rascunho" <?= selected($warning['status'], 'rascunho') ?>>Rascunho</option><option value="emitida" <?= selected($warning['status'], 'emitida') ?>>Emitida</option><option value="cancelada" <?= selected($warning['status'], 'cancelada') ?>>Cancelada</option></select></label>
  <label class="span-2">Motivo<input name="reason" value="<?= e($warning['reason']) ?>" required></label>
  <label class="span-2">Descrição da Advertência<textarea name="final_text"><?= e($warning['final_text']) ?></textarea></label>
  <label>Testemunha 1<input name="witness_1" value="<?= e($warning['witness_1']) ?>"></label>
  <label>Testemunha 2<input name="witness_2" value="<?= e($warning['witness_2']) ?>"></label>
  <label class="span-2">Responsável<input name="responsible" value="<?= e($warning['responsible']) ?>" required></label>
  <div class="form-actions span-2"><a class="button" href="<?= url('warnings') ?>">Voltar</a><button class="button primary">Salvar Advertência</button></div>
</form>
<script type="application/json" id="warning-template-data"><?= json_encode(array_map(fn($template) => ['id' => (string)$template['id'], 'title' => $template['title'], 'body' => $template['body']], $templates), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<script>
document.addEventListener('change', function(event) {
  var select = event.target.closest('[data-warning-template-select]');
  if (!select || !select.value) return;
  var dataEl = document.getElementById('warning-template-data');
  if (!dataEl) return;
  var templates = JSON.parse(dataEl.textContent || '[]');
  var template = templates.find(function(item) { return item.id === select.value; });
  if (!template) return;
  var form = select.closest('form');
  form.querySelector('[name="reason"]').value = template.title || '';
  form.querySelector('[name="final_text"]').value = template.body || '';
});
</script>
