<?php
$hasFilters = $q !== '' || $status !== 'ativo' || $departmentId > 0 || $jobId > 0;
$resultsLabel = count($employees) . ' ' . (count($employees) === 1 ? 'funcionário encontrado' : 'funcionários encontrados');
?>

<section class="panel directory-panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Pesquisar e filtrar</h2>
    </div>
    <a class="button primary" href="<?= url('employee_form') ?>">Novo funcionário</a>
  </div>

  <form class="directory-filters" method="get">
    <input type="hidden" name="page" value="employees">

    <label class="span-full">
      <span>Pesquisar</span>
      <div class="search-input-wrap">
        <input name="q" placeholder="Pesquisar por nome, CPF, e-mail ou código" value="<?= e($q) ?>">
        <button class="button info" type="submit">Buscar</button>
      </div>
    </label>

    <label>Status
      <select name="status">
        <?php foreach ($statusLabels as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= selected($status, $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>Setor
      <select name="department_id">
        <option value="0">Todos</option>
        <?php foreach ($departments as $department): ?>
          <option value="<?= (int)$department['id'] ?>" <?= selected($departmentId, $department['id']) ?>><?= e($department['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>Cargo
      <select name="job_id">
        <option value="0">Todos</option>
        <?php foreach ($jobs as $job): ?>
          <option value="<?= (int)$job['id'] ?>" <?= selected($jobId, $job['id']) ?>><?= e($job['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <div class="filter-actions">
      <button class="button primary" type="submit">Aplicar filtros</button>
      <?php if ($hasFilters): ?><a class="button" href="<?= url('employees') ?>">Limpar</a><?php endif; ?>
    </div>
  </form>

  <div class="directory-meta">
    <strong><?= e($resultsLabel) ?></strong>
    <?php if ($hasFilters): ?>
      <div class="active-filter-list">
        <?php if ($q !== ''): ?><span class="filter-pill">Busca: <?= e($q) ?></span><?php endif; ?>
        <span class="filter-pill">Status: <?= e($statusLabels[$status]) ?></span>
        <?php if ($departmentId > 0): ?>
          <?php foreach ($departments as $department): ?>
            <?php if ((int)$department['id'] === $departmentId): ?><span class="filter-pill">Setor: <?= e($department['name']) ?></span><?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($jobId > 0): ?>
          <?php foreach ($jobs as $job): ?>
            <?php if ((int)$job['id'] === $jobId): ?><span class="filter-pill">Cargo: <?= e($job['name']) ?></span><?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="table-wrap desktop-records">
    <table class="directory-table">
      <thead>
        <tr>
          <th>Funcionário</th>
          <th>Código</th>
          <th>Cargo e setor</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($employees as $employee): ?>
          <?php
          $photoUrl = !empty($employee['photo_path']) ? asset_url($employee['photo_path']) : null;
          $nameParts = preg_split('/\s+/', trim((string)$employee['full_name'])) ?: [];
          $initials = '';
          foreach (array_slice($nameParts, 0, 2) as $part) {
              $initials .= strtoupper(substr($part, 0, 1));
          }
          ?>
          <tr>
            <td>
              <div class="employee-listing">
                <div class="employee-avatar">
                  <?php if ($photoUrl): ?>
                    <img src="<?= e($photoUrl) ?>" alt="<?= e($employee['full_name']) ?>">
                  <?php else: ?>
                    <span><?= e($initials ?: 'RH') ?></span>
                  <?php endif; ?>
                </div>
                <div class="employee-listing-text">
                  <a href="<?= e(url('employee_profile', ['id' => $employee['id']])) ?>"><?= e($employee['full_name']) ?></a>
                  <span><?= e($employee['cpf']) ?></span>
                  <span><?= e($employee['email'] ?: 'Sem e-mail cadastrado') ?></span>
                </div>
              </div>
            </td>
            <td><span class="mono-badge"><?= e($employee['employee_code'] ?: '-') ?></span></td>
            <td>
              <strong><?= e($employee['job'] ?: 'Sem cargo') ?></strong><br>
              <span class="muted"><?= e($employee['department'] ?: 'Sem setor') ?></span>
            </td>
            <td><span class="status <?= e($employee['status']) ?>"><?= e(display_text($employee['status'])) ?></span></td>
            <td class="actions">
              <a class="button small info" href="<?= url('employee_form', ['id' => $employee['id']]) ?>">Editar</a>
              <a class="button small success" href="<?= url('documents', ['employee_id' => $employee['id']]) ?>">Documentos</a>
              <form method="post" action="<?= url('employee_delete') ?>" onsubmit="return confirm('Apagar este funcionário e os registros vinculados?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$employee['id'] ?>">
                <button class="link-button" type="submit">Apagar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$employees): ?>
          <tr><td colspan="5">Nenhum funcionário encontrado com os filtros atuais.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="mobile-records">
    <?php foreach ($employees as $employee): ?>
      <article class="mobile-record">
        <h3><a href="<?= e(url('employee_profile', ['id' => $employee['id']])) ?>"><?= e($employee['full_name']) ?></a></h3>
        <span class="status <?= e($employee['status']) ?>"><?= e(display_text($employee['status'])) ?></span>
        <dl class="record-details">
          <div><dt>Cargo e setor</dt><dd><?= e(($employee['job'] ?: 'Sem cargo') . ' · ' . ($employee['department'] ?: 'Sem setor')) ?></dd></div>
          <div><dt>Código do relógio</dt><dd><?= e($employee['employee_code'] ?: '—') ?></dd></div>
        </dl>
        <div class="actions">
          <a class="button small info" href="<?= e(url('employee_profile', ['id' => $employee['id']])) ?>">Abrir ficha</a>
          <a class="button small" href="<?= e(url('employee_form', ['id' => $employee['id']])) ?>">Editar</a>
          <form method="post" action="<?= e(url('employee_delete')) ?>" onsubmit="return confirm('Apagar este funcionário e os registros vinculados?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$employee['id'] ?>">
            <button class="link-button" type="submit">Apagar</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$employees): ?><p class="muted">Nenhum funcionário encontrado com os filtros atuais.</p><?php endif; ?>
  </div>
</section>
