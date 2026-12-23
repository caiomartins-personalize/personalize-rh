<?php $companyName = setting('company_name', config('app_name', 'Personalize')) ?: config('app_name', 'Personalize'); ?>
<main class="auth-body">
  <section class="auth-card">
    <?php if (setting('screen_logo_path')): ?>
      <img class="login-logo" src="<?= e(asset_url(setting('screen_logo_path'))) ?>" alt="<?= e($companyName) ?>">
    <?php else: ?>
      <div class="brand-mark"><?= e(strtoupper(substr($companyName, 0, 1))) ?></div>
    <?php endif; ?>
    <h1>RH Online</h1>
    <?php if ($error): ?><div class="alert danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>E-mail
        <input name="email" type="email" autocomplete="email" required>
      </label>
      <label>Senha
        <input name="password" type="password" autocomplete="current-password" required>
      </label>
      <button class="button primary full" type="submit">Entrar</button>
    </form>
  </section>
</main>
