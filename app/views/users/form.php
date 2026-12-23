<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)($userRecord['employee_id'] ?? 0)) {
        $selectedEmployee = $employee;
        break;
    }
}
?>

<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$userRecord['id'] > 0 ? 'Editar usuário' : 'Novo usuário' ?></h2>
  </div>

  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$userRecord['id'] ?>">

    <label>Nome
      <input name="name" required value="<?= e($userRecord['name']) ?>">
    </label>

    <label>E-mail
      <input name="email" type="email" required value="<?= e($userRecord['email']) ?>">
    </label>

    <label><?= (int)$userRecord['id'] > 0 ? 'Nova senha, se quiser trocar' : 'Senha inicial' ?>
      <input name="password" type="password" minlength="8" <?= (int)$userRecord['id'] > 0 ? '' : 'required' ?>>
    </label>

    <label>Perfil
      <select name="role">
        <option value="diretor" <?= selected($userRecord['role'], 'diretor') ?>>Diretor</option>
        <option value="gerente" <?= selected($userRecord['role'], 'gerente') ?>>Gerente</option>
        <option value="tecnico_administrativo" <?= selected($userRecord['role'], 'tecnico_administrativo') ?>>Técnico Administrativo</option>
        <option value="funcionario" <?= selected($userRecord['role'], 'funcionario') ?>>Funcionário</option>
      </select>
    </label>

    <div class="filter-block span-2">
      <label>Vincular funcionário</label>
      <div class="smart-combobox" data-combobox>
        <input type="hidden" name="employee_id" value="<?= e($userRecord['employee_id'] ?: '') ?>" data-combobox-value>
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

    <label><span>Usuário ativo</span><input class="check-input" type="checkbox" name="active" <?= !(int)$userRecord['id'] || (int)$userRecord['active'] ? 'checked' : '' ?>></label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('users') ?>">Voltar</a>
      <button class="button primary"><?= (int)$userRecord['id'] > 0 ? 'Salvar usuário' : 'Criar usuário' ?></button>
    </div>
  </form>
</section>
