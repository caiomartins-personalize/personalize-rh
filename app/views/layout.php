<?php
$user = current_user();
$currentPage = $_GET['page'] ?? 'dashboard';
$isCurrent = fn(array $pages): bool => in_array($currentPage, $pages, true);
$companyName = setting('company_name', config('app_name', 'Personalize')) ?: config('app_name', 'Personalize');
$brandInitial = strtoupper(substr($companyName, 0, 1));
$primaryColor = setting_color('primary_color', '#004b9b');
$accentColor = setting_color('accent_color', '#f7c600');
$globalFlash = consume_flash();
$assetBase = rtrim(config('base_path'), '/');
$assetRevision = static fn(string $path): string => (string)filemtime(ROOT_PATH . $path);
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($companyName) ?> - RH Online</title>
  <?php if (setting('favicon_path')): ?><link rel="icon" href="<?= e(asset_url(setting('favicon_path'))) ?>"><?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($assetBase) ?>/assets/css/app.css?v=<?= e($assetRevision('/assets/css/app.css')) ?>">
  <style>
    :root {
      --blue: <?= e($primaryColor) ?>;
      --blue-strong: <?= e(darker_hex($primaryColor)) ?>;
      --yellow: <?= e($accentColor) ?>;
    }
  </style>
</head>
<body>
  <?php if ($user): ?>
    <div class="menu-backdrop" data-menu-backdrop hidden></div>
    <aside class="sidebar" id="main-menu" aria-label="Menu do sistema">
      <div class="logo-row">
        <?php if (setting('screen_logo_path')): ?>
          <img class="sidebar-logo" src="<?= e(asset_url(setting('screen_logo_path'))) ?>" alt="<?= e($companyName) ?>">
        <?php else: ?>
          <div class="brand-mark"><?= e($brandInitial) ?></div>
        <?php endif; ?>
        <div class="brand-text">
          <strong><?= e($companyName) ?></strong>
          <span>RH Online</span>
        </div>
        <button class="menu-close" type="button" data-mobile-menu-close aria-label="Fechar menu">&times;</button>
      </div>
      <nav class="sidebar-nav" aria-label="Menu principal">
        <details class="nav-section" data-nav-section="painel" <?= $isCurrent(['dashboard']) ? 'open' : '' ?>>
          <summary>Painel</summary>
          <div class="nav-section-links">
            <a class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="<?= url('dashboard') ?>">Painel Inicial</a>
          </div>
        </details>

        <?php if (can_manage()): ?>
          <details class="nav-section" data-nav-section="funcionarios" <?= $isCurrent(['employees', 'employee_profile', 'employee_schedule', 'employee_form', 'documents', 'document_form', 'document_edit', 'occurrences', 'occurrence_form', 'vacations', 'vacation_form', 'warnings', 'warning_form']) ? 'open' : '' ?>>
            <summary>Funcionários</summary>
            <div class="nav-section-links">
              <a class="<?= $isCurrent(['employees', 'employee_profile', 'employee_form', 'employee_schedule']) ? 'active' : '' ?>" href="<?= url('employees') ?>">Funcionários</a>
              <a class="<?= in_array($currentPage, ['documents', 'document_form', 'document_edit'], true) ? 'active' : '' ?>" href="<?= url('documents') ?>">Documentos</a>
              <a class="<?= $currentPage === 'occurrences' || $currentPage === 'occurrence_form' ? 'active' : '' ?>" href="<?= url('occurrences') ?>">Ocorrências</a>
              <a class="<?= $currentPage === 'vacations' || $currentPage === 'vacation_form' ? 'active' : '' ?>" href="<?= url('vacations') ?>">Controle de Férias</a>
              <a class="<?= $currentPage === 'warnings' || $currentPage === 'warning_form' ? 'active' : '' ?>" href="<?= url('warnings') ?>">Advertências</a>
            </div>
          </details>

          <?php $currentSheetType = $_GET['sheet_type'] ?? 'epi'; ?>
          <details class="nav-section" data-nav-section="fichas-controle" <?= $isCurrent(['epi_deliveries', 'epi_delivery_form', 'epi_delivery_print', 'ficha_reports', 'equipment_checklists', 'equipment_checklist', 'equipment_checklist_print', 'equipment_losses']) ? 'open' : '' ?>>
            <summary>Fichas de Controle</summary>
            <div class="nav-section-links">
              <a class="<?= ($currentPage === 'epi_deliveries' || $currentPage === 'epi_delivery_form') && $currentSheetType === 'epi' ? 'active' : '' ?>" href="<?= url('epi_deliveries', ['sheet_type' => 'epi']) ?>">EPI</a>
              <a class="<?= ($currentPage === 'epi_deliveries' || $currentPage === 'epi_delivery_form') && $currentSheetType === 'epc' ? 'active' : '' ?>" href="<?= url('epi_deliveries', ['sheet_type' => 'epc']) ?>">EPC</a>
              <a class="<?= ($currentPage === 'epi_deliveries' || $currentPage === 'epi_delivery_form') && $currentSheetType === 'equipamento_individual' ? 'active' : '' ?>" href="<?= url('epi_deliveries', ['sheet_type' => 'equipamento_individual']) ?>">Equip. Individuais</a>
              <a class="<?= $currentPage === 'ficha_reports' ? 'active' : '' ?>" href="<?= url('ficha_reports') ?>">Relatórios</a>
              <a class="<?= $currentPage === 'equipment_losses' ? 'active' : '' ?>" href="<?= e(url('equipment_losses')) ?>">Relatório de perdas</a>
              <a class="<?= $isCurrent(['equipment_checklists', 'equipment_checklist', 'equipment_checklist_print']) ? 'active' : '' ?>" href="<?= e(url('equipment_checklists')) ?>">Conferência mensal</a>
            </div>
          </details>

          <details class="nav-section" data-nav-section="controle-ponto" <?= $isCurrent(['time_bank', 'time_report', 'calendar', 'time_import', 'time_entries', 'time_entry_edit']) ? 'open' : '' ?>>
            <summary>Controle de Ponto</summary>
            <div class="nav-section-links">
              <a class="<?= $currentPage === 'time_bank' ? 'active' : '' ?>" href="<?= url('time_bank') ?>">Banco de Horas</a>
              <a class="<?= $currentPage === 'time_report' ? 'active' : '' ?>" href="<?= url('time_report') ?>">Folha de Ponto</a>
              <a class="<?= $currentPage === 'calendar' ? 'active' : '' ?>" href="<?= url('calendar') ?>">Calendário</a>
              <a class="<?= $currentPage === 'time_import' ? 'active' : '' ?>" href="<?= url('time_import') ?>">Importar Arquivo</a>
            </div>
          </details>

          <details class="nav-section" data-nav-section="holerites" <?= $isCurrent(['payslips', 'payslip_form', 'payslip_print']) ? 'open' : '' ?>>
            <summary>Holerites</summary>
            <div class="nav-section-links">
              <a class="<?= $currentPage === 'payslips' || $currentPage === 'payslip_form' || $currentPage === 'payslip_print' ? 'active' : '' ?>" href="<?= url('payslips') ?>">Holerites</a>
            </div>
          </details>

          <details class="nav-section" data-nav-section="cadastros" <?= $isCurrent(['users', 'user_form', 'settings', 'setting_form', 'schedules', 'schedule_form', 'absence_types', 'absence_type_form', 'payroll_items', 'payroll_item_form', 'epi_items', 'epi_item_form', 'warning_templates', 'warning_template_form', 'branding']) ? 'open' : '' ?>>
            <summary>Cadastros</summary>
            <div class="nav-section-links">
              <a class="<?= in_array($currentPage, ['users', 'user_form'], true) ? 'active' : '' ?>" href="<?= url('users') ?>">Usuários</a>
              <a class="<?= in_array($currentPage, ['settings', 'setting_form'], true) ? 'active' : '' ?>" href="<?= url('settings') ?>">Cargos e Setores</a>
              <a class="<?= $currentPage === 'schedules' || $currentPage === 'schedule_form' ? 'active' : '' ?>" href="<?= url('schedules') ?>">Jornadas</a>
              <a class="<?= in_array($currentPage, ['absence_types', 'absence_type_form'], true) ? 'active' : '' ?>" href="<?= url('absence_types') ?>">Tipos de Abono</a>
              <a class="<?= in_array($currentPage, ['payroll_items', 'payroll_item_form'], true) ? 'active' : '' ?>" href="<?= url('payroll_items') ?>">Itens de Holerite</a>
              <a class="<?= in_array($currentPage, ['epi_items', 'epi_item_form'], true) ? 'active' : '' ?>" href="<?= url('epi_items') ?>">Itens de Fichas</a>
              <a class="<?= in_array($currentPage, ['warning_templates', 'warning_template_form'], true) ? 'active' : '' ?>" href="<?= url('warning_templates') ?>">Modelos de Advertência</a>
              <a class="<?= $currentPage === 'branding' ? 'active' : '' ?>" href="<?= url('branding') ?>">Logo e Impressão</a>
            </div>
          </details>

          <details class="nav-section" data-nav-section="relatorios" <?= $isCurrent(['reports']) ? 'open' : '' ?>>
            <summary>Relatórios</summary>
            <div class="nav-section-links">
              <a class="<?= $currentPage === 'reports' ? 'active' : '' ?>" href="<?= url('reports') ?>">Relatórios</a>
            </div>
          </details>
        <?php else: ?>
          <details class="nav-section" data-nav-section="area-funcionario" open>
            <summary>Área do Funcionário</summary>
            <div class="nav-section-links">
              <a class="<?= $currentPage === 'documents' ? 'active' : '' ?>" href="<?= url('documents') ?>">Meus documentos</a>
              <a class="<?= $currentPage === 'time_entries' ? 'active' : '' ?>" href="<?= url('time_entries') ?>">Banco de horas</a>
              <a class="<?= $currentPage === 'payslips' ? 'active' : '' ?>" href="<?= url('payslips') ?>">Meus holerites</a>
            </div>
          </details>
        <?php endif; ?>
      </nav>
      <div class="app-version">Versão <?= e(app_version('version')) ?></div>
    </aside>
    <main class="app-shell">
      <header class="topbar">
        <button class="button mobile-menu-trigger" type="button" data-mobile-menu-open aria-controls="main-menu" aria-expanded="false">
          <span aria-hidden="true">&#9776;</span> Menu
        </button>
        <div>
          <span class="eyebrow">Sistema RH</span>
          <h1><?= e($title ?? 'Painel') ?></h1>
        </div>
        <div class="user-chip">
          <span><?= e($user['name']) ?></span>
          <a class="button small danger" href="<?= url('logout') ?>">Sair</a>
        </div>
      </header>
      <section class="content">
        <?php
        $profileTabs = ['documents' => 'documentos', 'time_bank' => 'ponto', 'time_report' => 'ponto',
          'vacations' => 'ferias', 'occurrences' => 'ferias', 'warnings' => 'ferias', 'payslips' => 'holerites',
          'epi_deliveries' => 'equipamentos', 'ficha_reports' => 'equipamentos'];
        ?>
        <?php $profileEmployeeId = (int)($employeeId ?? $selectedEmployeeId ?? 0); ?>
        <?php if (can_manage() && $profileEmployeeId && isset($profileTabs[$currentPage])): ?>
          <div class="profile-return report-panel"><a class="button small" href="<?= e(url('employee_profile', ['id' => $profileEmployeeId, 'tab' => $profileTabs[$currentPage]])) ?>">Voltar à ficha</a></div>
        <?php endif; ?>
        <?php if ($globalFlash): ?>
          <div class="alert <?= e($globalFlash['type'] ?? 'danger') ?>"><?= e($globalFlash['message'] ?? '') ?></div>
        <?php endif; ?>
        <?php require $viewFile; ?>
      </section>
    </main>
  <?php else: ?>
    <?php require $viewFile; ?>
  <?php endif; ?>
  <script src="<?= e($assetBase) ?>/assets/js/app.js?v=<?= e($assetRevision('/assets/js/app.js')) ?>"></script>
</body>
</html>
