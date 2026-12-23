<section class="print-actions"><button class="button primary" onclick="window.print()">Imprimir</button></section>
<section class="print-payslip">
  <header>
    <div><?php if (setting('print_logo_path')): ?><img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="Logo"><?php else: ?><strong>Personalize Comunicação Visual</strong><?php endif; ?><span>Termo de entrega/troca - <?= e(ficha_type_short_label($delivery['sheet_type'] ?? 'epi')) ?></span></div>
    <div>Data: <?= date_br($delivery['delivery_date']) ?><br>Tipo: <?= e(epi_delivery_type_label($delivery['delivery_type'])) ?></div>
  </header>
  <p>Funcionário: <strong><?= e($delivery['full_name']) ?></strong><br>Cargo: <?= e($delivery['job'] ?? '-') ?><br>CPF: <?= e($delivery['cpf']) ?></p>
  <table><thead><tr><th>Item</th><th>CA</th><th>Validade</th><th>Tamanho</th><th>Qtd</th></tr></thead><tbody>
    <?php foreach ($lines as $line): ?><tr><td><?= e($line['item_name']) ?></td><td><?= e($line['ca']) ?></td><td><?= $line['expires_at'] ? date_br($line['expires_at']) : '-' ?></td><td><?= e($line['size_option']) ?></td><td><?= (int)$line['quantity'] ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php if ($delivery['exchange_reason'] || $delivery['return_reason'] || $delivery['old_returned']): ?>
    <p>Motivo da troca: <?= e(epi_exchange_reason_label($delivery['exchange_reason'])) ?>. Item antigo devolvido: <?= $delivery['old_returned'] ? 'Sim' : 'Não' ?>. Motivo da devolução: <?= e(epi_return_reason_label($delivery['return_reason'])) ?>.</p>
    <p>Gerar advertência: <?= $delivery['generate_warning'] ? 'Sim' : 'Não' ?>. Gerar desconto: <?= $delivery['generate_discount'] ? 'Sim' : 'Não' ?>.</p>
  <?php endif; ?>
  <p>Responsável pela entrega: <?= e($delivery['responsible']) ?></p>
  <p><?= e($delivery['notes']) ?></p>
  <div class="signature">Assinatura do funcionário</div>
</section>
