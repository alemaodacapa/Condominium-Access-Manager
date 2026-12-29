<?php
/**
 * CAM – Tela de Login.
 * Usuários já cadastrados acessam; novos cadastros passam por aprovação da administração.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
session_start_secure();

if (is_logged_in()) {
    redirect(base_url('dashboard.php'));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST[CSRF_TOKEN_NAME] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } else {
        $result = attempt_login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($result['ok']) {
            audit('login', 'users', 'Login realizado');
            redirect(base_url('dashboard.php'));
        }
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login – <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" autocomplete="off">
    <h1>🏢 <?= e(APP_NAME) ?></h1>
    <p class="sub">Acesso restrito · moradores, equipe e administração</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="field">
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" required autofocus
             value="<?= e($_POST['email'] ?? '') ?>" placeholder="voce@email.com">
    </div>

    <div class="field">
      <label for="password">Senha</label>
      <input type="password" id="password" name="password" required
             placeholder="••••••••">
    </div>

    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">

    <button class="btn btn-primary btn-lg" style="width:100%;justify-content:center" type="submit">
      Entrar
    </button>

    <p class="sub" style="margin-top:1.2rem;margin-bottom:0">
      Esqueceu a senha? Procure a portaria ou a administração.<br>
      Novo morador? Solicite o cadastro na portaria.
    </p>
  </form>
</div>
</body>
</html>
