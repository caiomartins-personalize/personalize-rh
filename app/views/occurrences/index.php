<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$employeeId) {
        $selectedEmployee = $employee;
        break;
    }
}
$hasFilters = $employeeId > 0 || $type !== '' || $status !== '';
?>

<section class="panel smart-filter-panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Filtrar ocorrências</h2>
    </div>
    <a class="button primary" href="<?= url('occurrence_form') ?>">Nova ocorrência</a>
  </div>

  <form method="get" class="smart-filter-form">
    <input type="hidden" name="page" value="occurrences">

    <div class="filter-block span-2">
      <label>Funcionário</label>
      <div class="smart-combobox" data-combobox>
        <input type="hidden" name="employee_id" value="<?= e($employeeId ?: '') ?>" data-combobox-value>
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

    <label>Tipo
      <select name="type">
        <option value="">Todos</option>
        <option value="ferias" <?= selected($type, 'ferias') ?>>Férias</option>
        <option value="atestado" <?= selected($type, 'atestado') ?>>Atestado</option>
        <option value="afastamento" <?= selected($type, 'afastamento') ?>>Afastamento</option>
        <option value="falta" <?= selected($type, 'falta') ?>>Falta</option>
        <option value="advertencia" <?= selected($type, 'advertencia') ?>>Advertência</option>
        <option value="desconto" <?= selected($type, 'desconto') ?>>Desconto</option>
        <option value="treinamento" <?= selected($type, 'treinamento') ?>>Treinamento</option>
        <option value="exame_medico_aso" <?= selected($type, 'exame_medico_aso') ?>>Exame Médico (ASO)</option>
      </select>
    </label>

    <label>Status
      <select name="status">
        <option value="">Todos</option>
        <option value="aberto" <?= selected($status, 'aberto') ?>>Aberto</option>
        <option value="aprovado" <?= selected($status, 'aprovado') ?>>Aprovado</option>
        <option value="recusado" <?= selected($status, 'recusado') ?>>Recusado</option>
        <option value="concluido" <?= selected($status, 'concluido') ?>>Concluído</option>
        <option value="cancelado" <?= selected($status, 'cancelado') ?>>Cancelado</option>
      </select>
    </label>

    <div class="filter-actions filter-actions-inline">
      <button class="button primary" type="submit">Aplicar filtros</button>
      <?php if ($hasFilters): ?><a class="button" href="<?= url('occurrences') ?>">Limpar</a><?php endif; ?>
    </div>
  </form>

  <?php if ($hasFilters): ?>
    <div class="directory-meta">
      <strong><?= count($occurrences) ?> registro(s)</strong>
      <div class="active-filter-list">
        <?php if ($selectedEmployee): ?><span class="filter-pill">Funcionário: <?= e($selectedEmployee['full_name']) ?></span><?php endif; ?>
        <?php if ($type !== ''): ?><span class="filter-pill">Tipo: <?= e(occurrence_type_label($type)) ?></span><?php endif; ?>
        <?php if ($status !== ''): ?><span class="filter-pill">Status: <?= e(display_text($status)) ?></span><?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Funcionário</th>
        <th>Tipo</th>
        <th>Período</th>
        <th>Título</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($occurrences as $item): ?>
        <tr>
          <td>
            <strong><?= e($item['full_name']) ?></strong><br>
            <span class="muted"><?= e(($item['employee_code'] ?: '--') . ' â€¢ ' . ($item['cpf'] ?: 'Sem CPF')) ?></span>
          </td>
          <td><?= e(occurrence_type_label($item['type'])) ?></td>
          <td><?= date_br($item['start_date']) ?> até <?= date_br($item['end_date']) ?></td>
          <td><?= e($item['title']) ?></td>
          <td><span class="status"><?= e(display_text($item['status'])) ?></span></td>
          <td class="actions">
            <button class="button small primary" type="button" onclick="document.getElementById('occurrence-print-<?= (int)$item['id'] ?>').showModal()">Imprimir</button>
            <a class="button small info" href="<?= url('occurrence_form', ['id' => $item['id']]) ?>">Editar</a>
            <form method="post" action="<?= url('occurrence_delete') ?>" onsubmit="return confirm('Apagar esta ocorrência?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$occurrences): ?><tr><td colspan="6">Nenhuma ocorrência registrada.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php foreach ($occurrences as $item): ?>
  <?php $attachments = $attachmentsByOccurrence[(int)$item['id']] ?? []; ?>
  <dialog class="print-modal" id="occurrence-print-<?= (int)$item['id'] ?>">
    <form class="stack" method="get" action="<?= e(rtrim(config('base_path'), '/')) ?>/index.php" target="_blank">
      <input type="hidden" name="page" value="occurrence_print">
      <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
      <input type="hidden" name="attachments_selected" value="1">
      <div class="modal-head">
        <div>
          <h3>Imprimir ocorrência</h3>
          <p><?= e($item['full_name']) ?></p>
        </div>
        <button class="icon-button" type="button" onclick="this.closest('dialog').close()">x</button>
      </div>
      <p class="muted">Selecione os anexos que também devem sair na impressão. Todos vêm marcados por padrão.</p>
      <?php if ($attachments): ?>
        <div class="check-list">
          <?php foreach ($attachments as $attachment): ?>
            <label class="check-row">
              <input type="checkbox" name="attachments[]" value="<?= (int)$attachment['id'] ?>" checked>
              <span><?= e($attachment['file_name']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="empty-inline">Nenhum anexo cadastrado para esta ocorrência.</p>
      <?php endif; ?>
      <div class="form-actions">
        <button class="button" type="button" onclick="this.closest('dialog').close()">Cancelar</button>
        <button class="button primary">Imprimir selecionados</button>
      </div>
    </form>
  </dialog>
<?php endforeach; ?>
