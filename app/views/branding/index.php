<section class="panel">
  <?php if (!empty($flash)): ?>
    <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>

    <label class="span-2">Nome da empresa
      <small>Esse nome aparece no topo do menu lateral, onde hoje aparece Personalize.</small>
      <input name="company_name" value="<?= e(setting('company_name', config('app_name', 'Personalize'))) ?>" maxlength="80" required>
    </label>

    <label>Cor principal
      <small>Usada no menu lateral, links e botões de destaque.</small>
      <input class="color-input" type="color" name="primary_color" value="<?= e(setting_color('primary_color', '#004b9b')) ?>">
    </label>

    <label>Cor de destaque
      <small>Usada nos botões amarelos e detalhes do sistema.</small>
      <input class="color-input" type="color" name="accent_color" value="<?= e(setting_color('accent_color', '#f7c600')) ?>">
    </label>

    <label>Logo para tela
      <small>Indicado: PNG horizontal, 360 x 120 px.</small>
      <input type="file" name="screen_logo_path" accept="image/*">
      <?php if (setting('screen_logo_path')): ?><img class="logo-preview" src="<?= e(asset_url(setting('screen_logo_path'))) ?>" alt="Logo tela"><?php endif; ?>
    </label>

    <label>Logo para impressão
      <small>Indicado: PNG em boa qualidade, 600 x 200 px.</small>
      <input type="file" name="print_logo_path" accept="image/*">
      <?php if (setting('print_logo_path')): ?><img class="logo-preview" src="<?= e(asset_url(setting('print_logo_path'))) ?>" alt="Logo impressão"><?php endif; ?>
    </label>

    <label>Favicon
      <small>Indicado: PNG quadrado, 64 x 64 px.</small>
      <input type="file" name="favicon_path" accept="image/*">
      <?php if (setting('favicon_path')): ?><img class="favicon-preview" src="<?= e(asset_url(setting('favicon_path'))) ?>" alt="Favicon"><?php endif; ?>
    </label>

    <div class="form-actions span-2">
      <button class="button primary">Salvar identidade visual</button>
    </div>
  </form>
</section>
