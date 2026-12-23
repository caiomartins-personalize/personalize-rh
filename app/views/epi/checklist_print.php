<?php
$company = setting('company_name', config('app_name', 'Personalize'));
$logo = setting('print_logo_path');
$answer = static fn(array $item, string $key): string => match ($item[$key] ?? '') {
    'sim' => 'Sim', 'nao' => 'Não', default => '—',
};
?>
<div class="print-actions">
  <button class="button primary" type="button" onclick="window.print()">Imprimir</button>
  <a class="button" href="<?= e(url('equipment_checklist', ['id' => $checklist['id']])) ?>">Voltar à conferência</a>
</div>
<article class="checklist-sheet">
  <header>
    <?php if ($logo): ?><img class="print-logo" src="<?= e(asset_url($logo)) ?>" alt="<?= e($company) ?>"><?php else: ?><strong><?= e($company) ?></strong><?php endif; ?>
    <?php if (setting('company_cnpj')): ?><p>CNPJ <?= e(setting('company_cnpj')) ?></p><?php endif; ?>
    <h2>Conferência mensal de EPIs e ferramentas individuais</h2>
    <dl class="record-details">
      <div><dt>Conferência nº</dt><dd><?= (int)$checklist['id'] ?></dd></div>
      <div><dt>Funcionário</dt><dd><?= e($checklist['employee_name']) ?></dd></div>
      <div><dt>Cargo</dt><dd><?= e($checklist['job_name'] ?? '—') ?></dd></div>
      <div><dt>Data da conferência</dt><dd><?= e(date_br($checklist['inspection_date'])) ?></dd></div>
      <div><dt>Responsável</dt><dd><?= e($checklist['responsible_name']) ?></dd></div>
      <?php if ($checklist['reason']): ?><div><dt>Motivo adicional</dt><dd><?= e($checklist['reason']) ?></dd></div><?php endif; ?>
    </dl>
  </header>
  <table>
    <thead><tr><th>Item</th><th>Qtd.</th><th>Houve relato de perda?</th><th>Está em bom estado?</th><th>Precisa substituir?</th></tr></thead>
    <tbody>
      <?php foreach ($items as $position => $item): ?>
        <tr>
          <th><?= $position + 1 ?>. <?= e($item['name']) ?><br><small><?= e(ficha_type_label($item['type'])) ?><?= $item['review'] ? ' · A revisar' : '' ?></small></th>
          <td><?= (int)$item['quantity'] ?></td>
          <?php foreach (['lost', 'good_condition', 'needs_replacement'] as $field): ?>
            <td><?= $blank ? '□ Sim &nbsp; □ Não' : e($answer($item, $field)) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="5">Nenhuma entrega encontrada até a data da conferência.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <section class="checklist-observations">
    <h3>Observações gerais</h3>
    <?php if ($blank): ?><div class="checklist-writing-lines" aria-hidden="true"><div></div><div></div><div></div><div></div></div>
    <?php else: ?><p><?= !empty($checklist['notes']) ? nl2br(e($checklist['notes'])) : 'Sem observações.' ?></p><?php endif; ?>
  </section>
  <footer class="checklist-signature">
    <div><p>________________________________</p>Assinatura do funcionário<br><?= e($checklist['employee_name']) ?></div>
    <div><p>____ / ____ / ________</p>Data da assinatura</div>
  </footer>
</article>
