<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$vacation['employee_id']) {
        $selectedEmployee = $employee;
        break;
    }
}
?>

<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($vacation['id']) ?>">

  <div class="filter-block span-2">
    <label>Funcionário</label>
    <div class="smart-combobox" data-combobox>
      <input type="hidden" name="employee_id" value="<?= e($vacation['employee_id'] ?: '') ?>" data-combobox-value>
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

  <label>Status<select name="status"><option value="programada" <?= selected($vacation['status'], 'programada') ?>>Programada</option><option value="aprovada" <?= selected($vacation['status'], 'aprovada') ?>>Aprovada</option><option value="em_andamento" <?= selected($vacation['status'], 'em_andamento') ?>>Em andamento</option><option value="concluida" <?= selected($vacation['status'], 'concluida') ?>>Concluída</option><option value="cancelada" <?= selected($vacation['status'], 'cancelada') ?>>Cancelada</option></select></label>
  <label>Início<input type="date" name="start_date" value="<?= e($vacation['start_date']) ?>" required></label>
  <label>Fim<input type="date" name="end_date" value="<?= e($vacation['end_date']) ?>" required></label>
  <label class="span-2">Observações<textarea name="notes"><?= e($vacation['notes']) ?></textarea></label>
  <div class="form-actions span-2"><a class="button" href="<?= url('vacations') ?>">Voltar</a><button class="button primary">Salvar férias</button></div>
</form>
