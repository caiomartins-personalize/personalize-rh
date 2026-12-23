<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)($entry['employee_id'] ?? 0)) {
        $selectedEmployee = $employee;
        break;
    }
}
?>

<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($entry['id']) ?>">

  <div class="filter-block span-2">
    <label>Funcionário</label>
    <div class="smart-combobox" data-combobox>
      <input type="hidden" name="employee_id" value="<?= e($entry['employee_id'] ?: '') ?>" data-combobox-value>
      <input
        type="text"
        value="<?= e($selectedEmployee['full_name'] ?? '') ?>"
        placeholder="Digite o nome, CPF ou código do funcionário"
        autocomplete="off"
        data-combobox-input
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

  <label>Data<input type="date" name="entry_date" value="<?= e($entry['entry_date']) ?>" required></label>
  <label>Hora<input type="time" name="entry_time" value="<?= e(substr((string)$entry['entry_time'], 0, 5)) ?>"></label>
  <label>Tipo<select name="direction"><option value="entrada" <?= selected($entry['direction'], 'entrada') ?>>Entrada</option><option value="saida" <?= selected($entry['direction'], 'saida') ?>>Saída</option></select></label>
  <label class="span-2">Linha original<textarea name="raw_line"><?= e($entry['raw_line']) ?></textarea></label>
  <div class="form-actions span-2"><a class="button" href="<?= url('time_entries') ?>">Voltar</a><button class="button primary">Salvar registro</button></div>
</form>
