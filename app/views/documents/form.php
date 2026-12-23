<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$document['id'] > 0 ? 'Editar documento' : 'Novo documento' ?></h2>
  </div>

  <form method="post" class="form-grid" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$document['id'] ?>">

    <label class="span-2">Funcionário
      <div class="smart-combobox" data-combobox>
        <input type="hidden" name="employee_id" value="<?= e($document['employee_id'] ?: '') ?>" data-combobox-value>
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
              <span><?= e(($employee['employee_code'] ?: '--') . ' • ' . ($employee['cpf'] ?: 'Sem CPF')) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </label>

    <label>Título
      <input name="title" value="<?= e($document['title']) ?>" required>
    </label>

    <label>Tipo
      <select name="type">
        <?php foreach (['Contrato', 'RG/CPF', 'CNH', 'Atestado', 'Exame', 'Certificado', 'Outros'] as $type): ?>
          <option value="<?= e($type) ?>" <?= selected($document['type'], $type) ?>><?= e($type) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="span-2">Arquivo
      <input type="file" name="document" <?= (int)$document['id'] > 0 ? '' : 'required' ?>>
      <?php if (!empty($document['file_name'])): ?><small>Arquivo atual: <?= e($document['file_name']) ?></small><?php endif; ?>
    </label>

    <label class="span-2">Observações
      <textarea name="notes"><?= e($document['notes']) ?></textarea>
    </label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('documents', $document['employee_id'] ? ['employee_id' => $document['employee_id']] : []) ?>">Voltar</a>
      <button class="button primary"><?= (int)$document['id'] > 0 ? 'Salvar documento' : 'Cadastrar documento' ?></button>
    </div>
  </form>
</section>
