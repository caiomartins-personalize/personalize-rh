<?php
$selectedEmployee = null;
$isThirteenth = $payslip['payslip_type'] === 'decimo_terceiro';
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$payslip['employee_id']) {
        $selectedEmployee = $employee;
        break;
    }
}
?>

<form method="post" class="panel payslip-editor">
  <?php if ($saveError): ?><p class="flash danger" role="alert"><?= e($saveError) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($payslip['id']) ?>">
  <div class="form-grid compact">
    <div class="filter-block span-2">
      <label>Funcionário</label>
      <div class="smart-combobox" data-combobox>
        <input type="hidden" name="employee_id" value="<?= e($payslip['employee_id'] ?: '') ?>" data-combobox-value>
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
    <label>Competência<input type="month" name="competence" value="<?= e($payslip['competence']) ?>" required></label>
    <label>Tipo de holerite
      <select name="payslip_type" data-payslip-type>
        <?php foreach (payroll_types() as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= selected($payslip['payslip_type'], $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label data-thirteenth-field <?= $isThirteenth ? '' : 'class="hidden"' ?>>Ano de referência
      <input type="number" name="reference_year" min="1900" max="9999" value="<?= e((string)($payslip['reference_year'] ?: substr($payslip['competence'], 0, 4))) ?>" <?= $isThirteenth ? 'required' : 'disabled' ?>>
    </label>
    <label data-thirteenth-field <?= $isThirteenth ? '' : 'class="hidden"' ?>>Parcela
      <select name="installment" <?= $isThirteenth ? 'required' : 'disabled' ?>>
        <option value="">Selecione</option>
        <?php foreach (payroll_installments() as $value => $label): ?>
          <option value="<?= $value ?>" <?= selected($payslip['installment'], $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <div class="holerite-box">
    <div class="holerite-head"><strong>Personalize Comunicação Visual</strong><span>Recibo de pagamento</span></div>
    <div class="table-wrap">
      <table class="payslip-lines">
        <thead><tr><th>Item</th><th>Tipo</th><th>Ref.</th><th>Valor</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($lines as $line): ?><?php partial('payroll/line.php', ['items' => $items, 'line' => $line]); ?><?php endforeach; ?>
          <?php if (!$lines): ?><?php partial('payroll/line.php', ['items' => $items, 'line' => null]); ?><?php endif; ?>
        </tbody>
      </table>
    </div>
    <button class="button" type="button" data-add-line=".payslip-lines">Adicionar linha</button>
  </div>
  <label>Observações<textarea name="notes"><?= e($payslip['notes']) ?></textarea></label>
  <div class="form-actions">
    <a class="button" href="<?= url('payslips') ?>">Voltar</a>
    <?php if ($payslip['id']): ?><a class="button success" target="_blank" href="<?= url('payslip_print', ['id' => $payslip['id']]) ?>">Imprimir</a><?php endif; ?>
    <button class="button primary">Salvar</button>
  </div>
</form>
<template id="line-template"><?php partial('payroll/line.php', ['items' => $items, 'line' => null]); ?></template>
<script>
document.querySelector('[data-payslip-type]').addEventListener('change', (event) => {
  const show = event.target.value === 'decimo_terceiro';
  event.target.form.querySelectorAll('[data-thirteenth-field]').forEach((field) => {
    field.classList.toggle('hidden', !show);
    const control = field.querySelector('input, select');
    control.disabled = !show;
    control.required = show;
  });
});
</script>
