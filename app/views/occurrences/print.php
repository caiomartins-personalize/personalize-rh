<?php
$printDate = $occurrence['end_date'] ?: $occurrence['start_date'];
$employeeLine = trim(($occurrence['job'] ?? '') . (($occurrence['department'] ?? '') ? ' - ' . $occurrence['department'] : ''));
$employeeLine = $employeeLine !== '' ? $employeeLine : '-';
$isImage = function (array $attachment): bool {
    $type = strtolower((string)($attachment['file_type'] ?? ''));
    $ext = strtolower(pathinfo((string)$attachment['file_name'], PATHINFO_EXTENSION));
    return str_starts_with($type, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
};
$isPdf = function (array $attachment): bool {
    $type = strtolower((string)($attachment['file_type'] ?? ''));
    $ext = strtolower(pathinfo((string)$attachment['file_name'], PATHINFO_EXTENSION));
    return $type === 'application/pdf' || $ext === 'pdf';
};
?>
<section class="print-actions">
  <button class="button primary" type="button" onclick="return printOccurrencePage(event)">Imprimir</button>
  <a class="button" href="<?= url('occurrences') ?>">Voltar</a>
</section>

<script>
function printOccurrencePage(event) {
  if (event) {
    event.preventDefault();
  }
  window.focus();
  setTimeout(function () {
    window.print();
  }, 150);
  return false;
}
</script>

<section class="occurrence-print-page">
  <header class="occurrence-print-header">
    <?php if (setting('print_logo_path')): ?><img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="Logo"><?php endif; ?>
    <h1><?= e($occurrence['title'] ?: 'Ocorrência') ?></h1>
  </header>

  <div class="occurrence-employee-box">
    <p><strong>Funcionário:</strong> <?= e($occurrence['full_name']) ?></p>
    <p><strong>Cargo:</strong> <?= e($employeeLine) ?></p>
    <p><strong>Período:</strong> <?= date_br($occurrence['start_date']) ?> até <?= date_br($occurrence['end_date']) ?></p>
    <p><strong>Status:</strong> <?= e(display_text($occurrence['status'])) ?></p>
  </div>

  <div class="occurrence-description-box">
    <?= nl2br(e($occurrence['description'] ?: 'Sem descrição informada.')) ?>
  </div>

  <footer class="occurrence-print-footer">
    <p>Pará de Minas, <?= date_br($printDate) ?></p>
    <div class="signature-grid occurrence-signatures">
      <div class="signature signature-named">Assinatura do funcionário<span>Nome: <?= e($occurrence['full_name']) ?></span></div>
      <div class="signature">Assinatura da Personalize</div>
    </div>
  </footer>
</section>

<?php foreach ($attachments as $attachment): ?>
  <?php $attachmentIsPdf = $isPdf($attachment); ?>
  <section class="occurrence-print-page attachment-page">
    <header class="occurrence-print-header compact">
      <?php if (setting('print_logo_path')): ?><img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="Logo"><?php endif; ?>
      <h1>Anexo da Ocorrência</h1>
    </header>

    <div class="occurrence-employee-box">
      <p><strong>Nome:</strong> <?= e($attachment['file_name']) ?></p>
      <p><strong>Funcionário:</strong> <?= e($occurrence['full_name']) ?></p>
      <p><strong>Cargo:</strong> <?= e($employeeLine) ?></p>
    </div>

    <div class="attachment-print-preview <?= $attachmentIsPdf ? 'pdf-preview' : '' ?>">
      <?php if ($isImage($attachment)): ?>
        <img class="attachment-print-image" src="<?= url('occurrence_attachment_view', ['id' => $attachment['id']]) ?>" alt="<?= e($attachment['file_name']) ?>">
      <?php elseif ($attachmentIsPdf): ?>
        <iframe class="attachment-print-pdf" src="<?= url('occurrence_attachment_view', ['id' => $attachment['id']]) ?>#toolbar=0&navpanes=0&scrollbar=0&zoom=page-fit&view=Fit" title="<?= e($attachment['file_name']) ?>" tabindex="-1"></iframe>
        <a class="button info attachment-open-link" href="<?= url('occurrence_attachment_view', ['id' => $attachment['id']]) ?>" target="_blank" rel="noopener">Abrir PDF original</a>
      <?php else: ?>
        <div class="attachment-print-placeholder">
          <strong><?= e($attachment['file_name']) ?></strong>
          <span>Arquivo selecionado para impressão. Caso o navegador não exiba o conteúdo, abra o anexo pelo cadastro da ocorrência.</span>
        </div>
      <?php endif; ?>
    </div>

    <footer class="occurrence-print-footer">
      <p>Pará de Minas, <?= date_br($printDate) ?></p>
      <div class="signature-grid occurrence-signatures">
        <div class="signature signature-named">Assinatura do funcionário<span>Nome: <?= e($occurrence['full_name']) ?></span></div>
        <div class="signature">Assinatura da Personalize</div>
      </div>
    </footer>
  </section>
<?php endforeach; ?>
