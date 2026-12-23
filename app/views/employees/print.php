<?php
$companyName = setting('company_name', config('app_name', 'Personalize')) ?: config('app_name', 'Personalize');
$printedAt = date('d/m/Y');
$value = static fn(mixed $text): string => trim((string)$text) !== '' ? (string)$text : '-';
$dateValue = static fn(?string $date): string => $date ? date_br($date) : '-';
$photoUrl = !empty($employee['photo_path']) ? asset_url($employee['photo_path']) : null;
$initials = array_reduce(
    array_slice(array_filter(explode(' ', (string)$employee['full_name'])), 0, 2),
    static fn(string $carry, string $part): string => $carry . strtoupper(substr($part, 0, 1)),
    ''
);
$sections = [
    'Identificação' => [
        'Nome completo' => $employee['full_name'],
        'CPF' => $employee['cpf'],
        'RG' => $employee['rg'],
        'Data de nascimento' => $dateValue($employee['birth_date'] ?? null),
        'Status' => display_text($employee['status']),
    ],
    'Vínculo com a empresa' => [
        'Código do relógio' => $employee['employee_code'],
        'Cargo' => $employee['job_name'] ?? null,
        'Setor' => $employee['department_name'] ?? null,
        'Jornada' => $employee['schedule_name'] ?? null,
        'Admissão' => $dateValue($employee['admission_date'] ?? null),
        'Tipo de contrato' => $employee['contract_type'],
        'Salário base' => money_br($employee['base_salary'] ?? 0),
    ],
    'Contato' => [
        'Telefone' => $employee['phone'],
        'E-mail' => $employee['email'],
        'Endereço' => $employee['address'],
        'Contato de emergência' => $employee['emergency_contact'],
    ],
    'Documentos e dados complementares' => [
        'PIS/PASEP' => $employee['pis'],
        'CTPS' => $employee['ctps'],
        'Dados bancários' => $employee['bank_info'],
    ],
];
?>

<section class="print-actions">
  <button class="button primary" type="button" onclick="window.print()">Imprimir</button>
  <a class="button" href="<?= url('employee_form', ['id' => $employee['id']]) ?>">Voltar</a>
</section>

<section class="employee-print-sheet">
  <header class="employee-print-header">
    <div>
      <?php if (setting('print_logo_path')): ?>
        <img class="print-logo" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="<?= e($companyName) ?>">
      <?php else: ?>
        <strong><?= e($companyName) ?></strong>
      <?php endif; ?>
      <span>Sistema RH</span>
    </div>
    <div class="employee-print-title">
      <h2>Ficha cadastral do funcionário</h2>
      <p>Documento emitido em <?= e($printedAt) ?></p>
    </div>
    <div class="employee-print-photo">
      <?php if ($photoUrl): ?>
        <img src="<?= e($photoUrl) ?>" alt="Foto do funcionário">
      <?php else: ?>
        <span><?= e($initials ?: 'RH') ?></span>
      <?php endif; ?>
    </div>
  </header>

  <div class="employee-print-status">
    <strong><?= e($employee['full_name']) ?></strong>
    <span><?= e(display_text($employee['status'])) ?></span>
  </div>

  <div class="employee-print-sections">
    <?php foreach ($sections as $sectionTitle => $items): ?>
      <section class="employee-print-section">
        <h3><?= e($sectionTitle) ?></h3>
        <div class="employee-print-grid">
          <?php foreach ($items as $label => $itemValue): ?>
            <div class="<?= in_array($label, ['Endereço', 'Dados bancários'], true) ? 'wide' : '' ?>">
              <small><?= e($label) ?></small>
              <strong><?= nl2br(e($value($itemValue))) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>

  <footer class="employee-print-footer">
    <p>Declaro que as informações acima correspondem aos dados cadastrais do funcionário nesta data.</p>
    <div class="signature-grid">
      <div class="signature">Assinatura do funcionário<span>Nome: <?= e($employee['full_name']) ?></span></div>
      <div class="signature">Assinatura do RH<span><?= e($companyName) ?></span></div>
    </div>
  </footer>
</section>
