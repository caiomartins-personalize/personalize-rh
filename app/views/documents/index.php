<?php $hasEmployeeFilter = can_manage() && $selectedEmployeeId > 0; ?>

<section class="panel directory-panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Consulta de documentos</h2>
    </div>
    <?php if (can_manage()): ?><a class="button primary" href="<?= url('document_form', $selectedEmployeeId ? ['employee_id' => $selectedEmployeeId] : []) ?>">Novo documento</a><?php endif; ?>
  </div>

  <?php if (can_manage()): ?>
    <form class="smart-filter-form" method="get">
      <input type="hidden" name="page" value="documents">

      <div class="filter-block span-2">
        <label>Funcionário</label>
        <div class="smart-combobox" data-combobox>
          <input type="hidden" name="employee_id" value="<?= e($selectedEmployeeId ?: '') ?>" data-combobox-value>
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
      </div>

      <div class="filter-actions filter-actions-inline">
        <button class="button primary" type="submit">Aplicar filtro</button>
        <?php if ($hasEmployeeFilter): ?><a class="button" href="<?= url('documents') ?>">Limpar</a><?php endif; ?>
      </div>
    </form>

    <?php if ($hasEmployeeFilter): ?>
      <div class="directory-meta">
        <strong><?= e($selectedEmployee['full_name'] ?? '') ?></strong>
        <div class="active-filter-list">
          <span class="filter-pill">Funcionário: <?= e($selectedEmployee['full_name'] ?? '') ?></span>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Data</th>
        <th>Funcionário</th>
        <th>Título</th>
        <th>Tipo</th>
        <th>Arquivo</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($documents as $doc): ?>
        <tr>
          <td><?= date_br($doc['created_at']) ?></td>
          <td>
            <strong><?= e($doc['full_name']) ?></strong><br>
            <span class="muted"><?= e(($doc['employee_code'] ?: '--') . ' • ' . ($doc['cpf'] ?: 'Sem CPF')) ?></span>
          </td>
          <td><?= e($doc['title']) ?></td>
          <td><?= e($doc['type']) ?></td>
          <td><a class="button small success" href="<?= url('document_download', ['id' => $doc['id']]) ?>">Baixar</a></td>
          <td class="actions">
            <?php if (can_manage()): ?>
              <a class="button small info" href="<?= url('document_form', ['id' => $doc['id']]) ?>">Editar</a>
              <form method="post" action="<?= url('document_delete') ?>" onsubmit="return confirm('Apagar este documento?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                <input type="hidden" name="employee_id" value="<?= (int)$selectedEmployeeId ?>">
                <button class="link-button">Apagar</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$documents): ?><tr><td colspan="6">Nenhum documento encontrado.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
