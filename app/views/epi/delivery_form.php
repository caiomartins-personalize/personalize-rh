<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$delivery['employee_id']) {
        $selectedEmployee = $employee;
        break;
    }
}
?>

<?php if ($linkedDelivery || $lossReview): ?>
  <form method="post" class="panel">
    <?= csrf_field() ?>
    <div class="panel-head">
      <h2>Perdas por item</h2>
      <a class="button" target="_blank" href="<?= e(url('epi_delivery_print', ['id' => $delivery['id']])) ?>">Imprimir entrega</a>
    </div>
    <p><?= e($selectedEmployee['full_name'] ?? '') ?> · Entrega nº <?= (int)$delivery['id'] ?> · <?= e(date_br($delivery['delivery_date'])) ?></p>
    <?php if ($linkedDelivery): ?><p class="muted">Esta entrega tem uma substituição vinculada. Os dados da troca são preservados.</p><?php endif; ?>
    <p class="muted">Use zero para confirmar que o item não foi reposto por perda. Campo em branco mantém a classificação pelo histórico da entrega.</p>
    <div class="form-grid">
      <?php foreach ($lines as $line): ?>
        <label><?= e($line['item_name']) ?> · <?= (int)$line['quantity'] ?> un. entregues
          <input type="number" name="line_loss[<?= (int)$line['id'] ?>]" min="0" max="<?= (int)$line['quantity'] ?>" step="1" value="<?= e($line['lost_quantity']) ?>" placeholder="Quantidade reposta por perda">
        </label>
      <?php endforeach; ?>
    </div>
    <div class="form-actions">
      <a class="button" href="<?= e(url('equipment_losses', ['month' => substr($delivery['delivery_date'], 0, 7), 'sheet_type' => $sheetType, 'employee_id' => $delivery['employee_id']])) ?>">Ver perdas do mês</a>
      <a class="button" href="<?= e(url('epi_deliveries', ['sheet_type' => $sheetType])) ?>">Voltar às entregas</a>
      <button class="button primary" name="action" value="save_loss_quantities">Salvar perdas</button>
    </div>
  </form>
<?php else: ?>
<form method="post" class="panel">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($delivery['id']) ?>">
  <input type="hidden" name="sheet_type" value="<?= e($sheetType) ?>">
  <div class="form-grid compact">
    <div class="filter-block span-2">
      <label>Funcionário</label>
      <div class="smart-combobox" data-combobox>
        <input type="hidden" name="employee_id" value="<?= e($delivery['employee_id'] ?: '') ?>" data-combobox-value>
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
    <label>Data<input type="date" name="delivery_date" value="<?= e($delivery['delivery_date']) ?>" required></label>
    <label>Tipo<select name="delivery_type">
      <option value="admissao" <?= selected($delivery['delivery_type'], 'admissao') ?>>Admissão</option>
      <option value="periodico_troca" <?= selected($delivery['delivery_type'], 'periodico_troca') ?>>Periódico ou Troca</option>
      <option value="mudanca_funcao" <?= selected($delivery['delivery_type'], 'mudanca_funcao') ?>>Mudança de Função</option>
      <option value="primeira_entrega" <?= selected($delivery['delivery_type'], 'primeira_entrega') ?>>Primeira Entrega</option>
      <option value="perda" <?= selected($delivery['delivery_type'], 'perda') ?>>Perda</option>
      <option value="reforco_seguranca" <?= selected($delivery['delivery_type'], 'reforco_seguranca') ?>>Reforço de Segurança</option>
      <option value="atualizacao_normas" <?= selected($delivery['delivery_type'], 'atualizacao_normas') ?>>Atualização de Normas</option>
    </select></label>
    <label>Motivo da troca<select name="exchange_reason"><option value="">Não se aplica</option><option value="validade" <?= selected($delivery['exchange_reason'], 'validade') ?>>Validade do item</option><option value="solicitacao_funcionario" <?= selected($delivery['exchange_reason'], 'solicitacao_funcionario') ?>>Solicitação do funcionário</option><option value="analise_responsavel" <?= selected($delivery['exchange_reason'], 'analise_responsavel') ?>>Análise pelo responsável</option></select></label>
    <label><span>Item antigo devolvido</span><input class="check-input" type="checkbox" name="old_returned" <?= $delivery['old_returned'] ? 'checked' : '' ?>></label>
    <label>Motivo da devolução<select name="return_reason"><option value="">Selecione</option><option value="desgaste_natural" <?= selected($delivery['return_reason'], 'desgaste_natural') ?>>Desgaste Natural</option><option value="perda" <?= selected($delivery['return_reason'], 'perda') ?>>Perda</option><option value="mal_uso" <?= selected($delivery['return_reason'], 'mal_uso') ?>>Mal Uso</option><option value="validade" <?= selected($delivery['return_reason'], 'validade') ?>>Validade</option></select></label>
    <label><span>Gerar advertência</span><input class="check-input" type="checkbox" name="generate_warning" <?= $delivery['generate_warning'] ? 'checked' : '' ?>></label>
    <label><span>Gerar desconto</span><input class="check-input" type="checkbox" name="generate_discount" <?= $delivery['generate_discount'] ? 'checked' : '' ?>></label>
    <label class="span-2">Responsável pela entrega<input name="responsible" value="<?= e($delivery['responsible']) ?>" required></label>
  </div>
  <div class="holerite-box">
    <div class="panel-head"><h2>Lista de <?= e($sheetShortLabel) ?></h2><button class="button info" type="button" data-add-epi onclick="addEpiLine(); return false;">Adicionar item</button></div>
    <?php if ($sheetType !== 'epc'): ?><p class="alert warning" data-replacement-error hidden>Não foi possível carregar os itens anteriores. Confira a conexão e tente novamente.</p><?php endif; ?>
    <p class="muted">Em <strong>Qtd. por perda</strong>, informe quantas unidades da linha foram repostas por perda. Nos registros antigos, use zero para confirmar que o item não foi perdido ou deixe em branco para manter a classificação pelo histórico.</p>
    <div class="table-wrap"><table class="epi-lines"><thead><tr><th>Item cadastrado</th><th>Nome manual</th><th>CA</th><th>Validade</th><th>Tamanho</th><th>Qtd</th><th>Qtd. por perda</th><?php if ($sheetType !== 'epc'): ?><th>Substituição</th><?php endif; ?><th></th></tr></thead><tbody>
      <?php foreach ($lines as $line): ?><?php partial('epi/line.php', compact('items', 'line', 'sheetType')); ?><?php endforeach; ?>
      <?php if (!$lines): ?><?php partial('epi/line.php', ['items'=>$items, 'line'=>null, 'sheetType'=>$sheetType]); ?><?php endif; ?>
    </tbody></table></div>
  </div>
  <label>Observações<textarea name="notes"><?= e($delivery['notes']) ?></textarea></label>
  <div class="form-actions">
    <a class="button" href="<?= url('epi_deliveries', ['sheet_type' => $sheetType]) ?>">Voltar</a>
    <?php if ($delivery['id']): ?><a class="button success" target="_blank" href="<?= url('epi_delivery_print', ['id' => $delivery['id']]) ?>">Imprimir</a><?php endif; ?>
    <button class="button primary">Salvar</button>
  </div>
</form>
<template id="epi-line-template"><?php partial('epi/line.php', ['items'=>$items, 'line'=>null, 'sheetType'=>$sheetType]); ?></template>
<script>
function reindexEpiRowsInline() {
  document.querySelectorAll('.epi-lines tbody tr').forEach(function(row, index) {
    var checkbox = row.querySelector('[data-indefinite-validity]');
    if (checkbox) checkbox.value = String(index);
  });
}

function fillEpiRowInline(select) {
  var option = select.options[select.selectedIndex];
  var row = select.closest('tr');
  if (!row || !option || !option.value) return;
  row.querySelector('[name="item_name[]"]').value = option.dataset.name || '';
  row.querySelector('[name="ca[]"]').value = option.dataset.ca || '';
  row.querySelector('[name="validity_months[]"]').value = option.dataset.validity || '';
  row.querySelector('[name="size_option[]"]').value = option.dataset.size || '';
  var indefinite = row.querySelector('[data-indefinite-validity]');
  if (indefinite) indefinite.checked = !option.dataset.validity;
}

function addEpiLine() {
  var table = document.querySelector('.epi-lines');
  var template = document.querySelector('#epi-line-template');
  if (!table || !template) return;
  table.querySelector('tbody').appendChild(template.content.cloneNode(true));
  reindexEpiRowsInline();
}

document.addEventListener('change', function(event) {
  var select = event.target.closest('[data-epi-select]');
  if (select) fillEpiRowInline(select);
});

document.addEventListener('click', function(event) {
  if (event.target.closest('[data-remove-row]')) {
    setTimeout(reindexEpiRowsInline, 0);
  }
});

reindexEpiRowsInline();

const replacementFields = document.querySelectorAll('.epi-lines [data-replacement-options]');
if (replacementFields.length) {
  const deliveryForm = document.querySelector('.epi-lines').closest('form');
  const employee = deliveryForm.querySelector('[data-combobox-value]');
  const date = deliveryForm.elements.delivery_date;
  const loadError = deliveryForm.querySelector('[data-replacement-error]');
  let request = 0;
  async function loadReplacementOptions(keepSelection = false) {
    const sequence = ++request;
    const fields = [...deliveryForm.querySelectorAll('[data-replacement-options]')];
    const previousValues = fields.map((field) => field.value);
    loadError.hidden = true;
    fields.forEach((field) => field.querySelectorAll('[data-previous-equipment]').forEach((option) => option.remove()));
    if (!employee.value || !date.value) return;
    const endpoint = new URL(replacementFields[0].dataset.replacementOptions, window.location.href);
    endpoint.searchParams.set('employee_id', employee.value);
    endpoint.searchParams.set('date', date.value);
    endpoint.searchParams.set('sheet_type', deliveryForm.elements.sheet_type.value);
    endpoint.searchParams.set('delivery_id', deliveryForm.elements.id.value);
    try {
      const response = await fetch(endpoint);
      if (!response.ok) throw new Error();
      const items = await response.json();
      if (sequence !== request) return;
      fields.forEach((field, index) => {
        items.forEach((item) => {
          const option = new Option(item.label, item.id);
          option.dataset.previousEquipment = '';
          field.add(option);
        });
        if (keepSelection && [...field.options].some((option) => option.value === previousValues[index])) {
          field.value = previousValues[index];
        }
      });
    } catch {
      if (sequence === request) loadError.hidden = false;
    }
  }
  deliveryForm.querySelector('[data-combobox-input]').addEventListener('input', () => setTimeout(loadReplacementOptions, 0));
  date.addEventListener('change', () => loadReplacementOptions());
  deliveryForm.addEventListener('click', (event) => {
    if (event.target.closest('[data-combobox-option], [data-add-epi]')) {
      setTimeout(() => loadReplacementOptions(Boolean(event.target.closest('[data-add-epi]'))), 0);
    }
  });
  loadReplacementOptions();
}

document.querySelector('.epi-lines').closest('form').addEventListener('input', (event) => {
  if (event.target.name !== 'quantity[]') return;
  const loss = event.target.closest('tr').querySelector('[name="lost_quantity[]"]');
  loss.max = event.target.value;
});
</script>
<?php endif; ?>
