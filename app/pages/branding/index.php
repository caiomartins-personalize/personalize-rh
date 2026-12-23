<?php

require_manage();
verify_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $companyName = trim($_POST['company_name'] ?? '');
    save_setting('company_name', $companyName !== '' ? $companyName : config('app_name', 'Personalize'));

    foreach (['primary_color', 'accent_color'] as $colorKey) {
        $color = trim($_POST[$colorKey] ?? '');
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            save_setting($colorKey, $color);
        }
    }

    $brandingPath = ROOT_PATH . '/assets/uploads/branding';
    if (!is_dir($brandingPath) && !mkdir($brandingPath, 0755, true)) {
        $errors[] = 'Nao foi possivel criar a pasta de imagens. Verifique a permissao de assets/uploads/branding.';
    }

    if (is_dir($brandingPath) && !is_writable($brandingPath)) {
        $errors[] = 'A pasta assets/uploads/branding esta sem permissao de escrita.';
    }

    foreach (['screen_logo_path', 'print_logo_path', 'favicon_path'] as $key) {
        if (empty($_FILES[$key]) || ($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if (($_FILES[$key]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'Falha no envio de uma das imagens. Tente novamente.';
            continue;
        }

        $original = basename($_FILES[$key]['name']);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'svg'], true)) {
            $errors[] = 'Formato de imagem nao permitido: ' . $original;
            continue;
        }

        if (!is_dir($brandingPath) || !is_writable($brandingPath)) {
            continue;
        }

        $stored = 'assets/uploads/branding/' . $key . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($_FILES[$key]['tmp_name'], ROOT_PATH . '/' . $stored)) {
            save_setting($key, $stored);
        } else {
            $errors[] = 'Nao foi possivel salvar a imagem ' . $original . '. Verifique a permissao da pasta assets/uploads/branding.';
        }
    }

    $_SESSION['flash'] = [
        'type' => $errors ? 'danger' : 'success',
        'message' => $errors ? implode(' ', $errors) : 'Identidade visual salva com sucesso.',
    ];

    redirect('branding');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

render('branding/index.php', [
    'title' => 'Logo e Impressao',
    'flash' => $flash,
]);
