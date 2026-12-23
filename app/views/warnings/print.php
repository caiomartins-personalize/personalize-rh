<section class="print-actions"><button class="button primary" onclick="window.print()">Imprimir</button></section>
<section class="print-payslip">
  <header>
    <div><?php if (setting('print_logo_path')): ?><img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="Logo"><?php else: ?><strong>Personalize Comunicação Visual</strong><?php endif; ?><span>Advertência disciplinar</span></div>
    <div>Data: <?= date_br($warning['warning_date']) ?><br>Status: <?= e(display_text($warning['status'])) ?></div>
  </header>
  <p>Funcionário: <strong><?= e($warning['full_name']) ?></strong><br>Cargo: <?= e($warning['job'] ?? '-') ?> - Setor: <?= e($warning['department'] ?? '-') ?><br>CPF: <?= e($warning['cpf']) ?></p>
  <h2><?= e($warning['reason']) ?></h2>
  <p><?= nl2br(e($warning['final_text'])) ?></p>
  <div class="signature-grid">
    <div class="signature">Funcionário</div>
    <div class="signature">Responsável: <?= e($warning['responsible']) ?></div>
    <div class="signature">Testemunha 1: <?= e($warning['witness_1']) ?></div>
    <div class="signature">Testemunha 2: <?= e($warning['witness_2']) ?></div>
  </div>
</section>
