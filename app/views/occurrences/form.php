<?php
$selectedEmployee = null;
foreach ($employees as $employee) {
    if ((int)$employee['id'] === (int)$occurrence['employee_id']) {
        $selectedEmployee = $employee;
        break;
    }
}
?>

<form method="post" enctype="multipart/form-data" class="panel form-grid">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($occurrence['id']) ?>">

  <div class="filter-block span-2">
    <label>Funcionário</label>
    <div class="smart-combobox" data-combobox>
      <input type="hidden" name="employee_id" value="<?= e($occurrence['employee_id'] ?: '') ?>" data-combobox-value>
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

  <label>Tipo<select name="type"><option value="ferias" <?= selected($occurrence['type'], 'ferias') ?>>Férias</option><option value="atestado" <?= selected($occurrence['type'], 'atestado') ?>>Atestado</option><option value="afastamento" <?= selected($occurrence['type'], 'afastamento') ?>>Afastamento</option><option value="falta" <?= selected($occurrence['type'], 'falta') ?>>Falta</option><option value="advertencia" <?= selected($occurrence['type'], 'advertencia') ?>>Advertência</option><option value="desconto" <?= selected($occurrence['type'], 'desconto') ?>>Desconto</option><option value="treinamento" <?= selected($occurrence['type'], 'treinamento') ?>>Treinamento</option><option value="exame_medico_aso" <?= selected($occurrence['type'], 'exame_medico_aso') ?>>Exame Médico (ASO)</option></select></label>
  <label>Início<input type="date" name="start_date" value="<?= e($occurrence['start_date']) ?>" required></label>
  <label>Fim<input type="date" name="end_date" value="<?= e($occurrence['end_date']) ?>"></label>
  <label>Título<input name="title" value="<?= e($occurrence['title']) ?>" required></label>
  <label>Status<select name="status"><option value="aberto" <?= selected($occurrence['status'], 'aberto') ?>>Aberto</option><option value="aprovado" <?= selected($occurrence['status'], 'aprovado') ?>>Aprovado</option><option value="recusado" <?= selected($occurrence['status'], 'recusado') ?>>Recusado</option><option value="concluido" <?= selected($occurrence['status'], 'concluido') ?>>Concluído</option><option value="cancelado" <?= selected($occurrence['status'], 'cancelado') ?>>Cancelado</option></select></label>
  <label class="span-2">Descrição<textarea name="description"><?= e($occurrence['description']) ?></textarea></label>
  <label class="span-2">Anexar imagens ou documentos
    <input type="file" name="attachments[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,image/*">
  </label>
  <div class="form-actions span-2"><a class="button" href="<?= url('occurrences') ?>">Voltar</a><button class="button primary">Salvar ocorrência</button></div>
</form>

<?php if ($occurrence['id']): ?>
  <section class="panel table-wrap">
    <div class="panel-head"><h2>Anexos da ocorrência</h2></div>
    <table><thead><tr><th>Data</th><th>Arquivo</th><th>Tipo</th><th>Tamanho</th><th></th></tr></thead><tbody>
      <?php foreach ($attachments as $file): ?>
        <tr>
          <td><?= date_br($file['created_at']) ?></td>
          <td><?= e($file['file_name']) ?></td>
          <td><?= e($file['file_type']) ?></td>
          <td><?= number_format(((int)$file['file_size']) / 1024, 1, ',', '.') ?> KB</td>
          <td class="actions">
            <a class="button small success" href="<?= url('occurrence_attachment_download', ['id' => $file['id']]) ?>">Baixar</a>
            <form method="post" action="<?= url('occurrence_attachment_delete') ?>" onsubmit="return confirm('Apagar este anexo?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $file['id'] ?>"><button class="link-button">Apagar</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$attachments): ?><tr><td colspan="5">Nenhum anexo nesta ocorrência.</td></tr><?php endif; ?>
    </tbody></table>
  </section>
<?php endif; ?>
