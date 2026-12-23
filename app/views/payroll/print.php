<section class="print-actions"><button class="button primary" onclick="window.print()">Imprimir</button></section>
<section class="print-payslip">
  <header>
    <div><?php if (setting('print_logo_path')): ?><img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="Logo"><?php else: ?><strong>Personalize Comunicação Visual</strong><?php endif; ?><span>Holerite - <?= month_br($payslip['competence']) ?></span></div>
    <div>
      Funcionário: <strong><?= e($payslip['full_name']) ?></strong><br>
      Cargo: <?= e($payslip['job_name'] ?? '-') ?><br>
      CPF: <?= e($payslip['cpf']) ?>
      <br>Tipo: <?= e(payroll_label($payslip)) ?>
    </div>
  </header>
  <table>
    <thead><tr><th>Descrição</th><th>Ref.</th><th>Proventos</th><th>Descontos</th></tr></thead>
    <tbody>
      <?php foreach ($lines as $line): ?><tr><td><?= e($line['description']) ?></td><td><?= e($line['reference']) ?></td><td><?= $line['kind'] === 'provento' ? money_br($line['amount']) : '' ?></td><td><?= $line['kind'] === 'desconto' ? money_br($line['amount']) : '' ?></td></tr><?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="2">Totais</th><th><?= money_br($earnings) ?></th><th><?= money_br($discounts) ?></th></tr><tr><th colspan="3">Líquido a receber</th><th><?= money_br($net) ?></th></tr></tfoot>
  </table>
  <p><?= e($payslip['notes']) ?></p>
  <div class="receipt-declaration">
    <p>DECLARO TER RECEBIDO A IMPORTÂNCIA LÍQUIDA DISCRIMINADA NESTE RECIBO.</p>
    <div class="receipt-fields">
      <div class="signature date-signature">Data</div>
      <div class="signature employee-signature">Assinatura do funcionário</div>
    </div>
  </div>
</section>
