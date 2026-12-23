<section class="panel">
  <div class="panel-head"><h2>Arquivo de ponto</h2></div>
  <?php if ($message): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="form-grid compact">
    <?= csrf_field() ?>
    <label class="span-2">Arquivo CSV do ponto<input type="file" name="csv" accept=".csv,.txt" required></label>
    <label class="span-2">Observações da importação<textarea name="notes" placeholder="Ex.: arquivo exportado do mês, ajustes conhecidos, relógio usado"></textarea></label>
    <button class="button primary span-2">Importar e tratar arquivo</button>
  </form>
</section>
<section class="panel table-wrap">
  <div class="panel-head"><h2>Histórico de importações</h2></div>
  <table>
    <thead>
      <tr><th>Data</th><th>Arquivo</th><th>Linhas</th><th>Importados</th><th>Observações</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($imports as $import): ?>
        <tr>
          <td><?= date_br($import['created_at']) ?></td>
          <td><?= e($import['original_file']) ?></td>
          <td><?= $import['rows_total'] ?></td>
          <td><?= $import['rows_imported'] ?></td>
          <td><?= e($import['notes']) ?></td>
          <td class="actions">
            <a class="button small success" href="<?= url('time_import_report', ['id' => $import['id']]) ?>">Relatório</a>
            <form method="post" action="<?= url('time_delete_import') ?>" onsubmit="return confirm('Apagar esta importação e todos os registros dela?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $import['id'] ?>">
              <button class="link-button">Apagar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$imports): ?><tr><td colspan="6">Nenhuma importação realizada.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
