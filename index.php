<?php
/**
 * CAM – Login e Cadastro público.
 * ?pg=login (padrão) | ?pg=register — novos cadastros entram como "pendente"
 * e são aprovados pela administração no painel TI/Administração.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
session_start_secure();

if (is_logged_in()) {
    redirect(base_url('dashboard.php'));
}

$perfilMap = [
    'morador'      => ['resident',  'Morador'],
    'portaria'     => ['reception', 'Portaria / Recepção'],
    'prestador'    => ['staff',     'Prestador de Serviço'],
    'funcionario'  => ['staff',     'Funcionário'],
    'rh'           => ['hr',        'Recursos Humanos'],
    'administracao'=> ['manager',   'Administração'],
    'gerencia'     => ['manager',   'Gerência Geral'],
    'ti'           => ['admin',     'Equipe de TI'],
    'visitante'    => ['resident',  'Visitante'],
];
$perfil = strtolower((string)($_GET['perfil'] ?? $_POST['perfil'] ?? ''));
$page   = ($_GET['pg'] ?? 'login') === 'register' ? 'register' : 'login';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'login');
    if (!csrf_validate($_POST[CSRF_TOKEN_NAME] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } elseif ($action === 'register') {
        $name  = trim((string)($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password2'] ?? '');
        $role  = $perfilMap[$perfil][0] ?? 'resident';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            $error = 'Informe nome, e-mail válido e senha com no mínimo 8 caracteres.';
        } elseif ($pass !== $pass2) {
            $error = 'As senhas não conferem.';
        } else {
            $pdo = db();
            $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $st->execute([$email]);
            if ($st->fetch()) {
                $error = 'Este e-mail já está cadastrado. Faça login ou procure a administração.';
            } else {
                // Verifica se a tabela suporta o campo de aprovação
                $hasActive = false;
                try {
                    $cols = $pdo->query('SHOW COLUMNS FROM users LIKE "active"')->fetchAll();
                    $hasActive = (bool)$cols;
                } catch (Throwable $e) { /* ignore */ }
                $sql = $hasActive
                    ? 'INSERT INTO users (name, email, phone, password_hash, role, active) VALUES (?,?,?,?,?,0)'
                    : 'INSERT INTO users (name, email, phone, password_hash, role) VALUES (?,?,?,?,?)';
                $pdo->prepare($sql)->execute([$name, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT), $role]);
                audit('register', 'users', 'Cadastro pendente: ' . $email);
                $success = 'Cadastro recebido! Sua conta será ativada pela administração após verificação. Você receberá acesso pelo e-mail informado.';
                $page = 'login';
            }
        }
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
<body class="auth-body">
<div class="login-wrap">
  <form class="login-card" method="post" autocomplete="off" action="<?= base_url('index.php?pg=' . $page . ($perfil ? '&perfil=' . $perfil : '')) ?>">
    <h1>🏢 <?= e(APP_NAME) ?></h1>
    <p class="sub">
      <?php if ($page === 'register'): ?>
        Cadastro<?= $perfil && isset($perfilMap[$perfil]) ? ' · ' . e($perfilMap[$perfil][1]) : '' ?> — a conta será ativada pela administração
      <?php else: ?>
        Acesso restrito · moradores, equipe e administração
      <?php endif; ?>
    </p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($page === 'register'): ?>
    <div class="field">
      <label for="name">Nome completo</label>
      <input type="text" id="name" name="name" required autofocus value="<?= e($_POST['name'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="phone">Telefone / WhatsApp</label>
      <input type="tel" id="phone" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="(00) 00000-0000">
    </div>
    <div class="field">
      <label for="perfil_sel">Tipo de acesso</label>
      <select id="perfil_sel" name="perfil" onchange="location.href='<?= base_url('index.php?pg=register') ?>&perfil='+this.value">
        <?php foreach ($perfilMap as $k => [$r, $lbl]): ?>
          <option value="<?= e($k) ?>" <?= $perfil === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>

    <div class="field">
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" required
             <?= $page === 'login' ? 'autofocus' : '' ?>
             value="<?= e($_POST['email'] ?? '') ?>" placeholder="voce@email.com">
    </div>

    <div class="field">
      <label for="password">Senha</label>
      <input type="password" id="password" name="password" required minlength="8"
             placeholder="••••••••">
    </div>

    <?php if ($page === 'register'): ?>
    <div class="field">
      <label for="password2">Confirmar senha</label>
      <input type="password" id="password2" name="password2" required minlength="8" placeholder="••••••••">
    </div>
    <?php endif; ?>

    <input type="hidden" name="action" value="<?= $page === 'register' ? 'register' : 'login' ?>">
    <input type="hidden" name="<?= CSRF_TOKEN_NAME ?>" value="<?= csrf_token() ?>">

    <button class="btn btn-primary btn-lg" style="width:100%;justify-content:center" type="submit">
      <?= $page === 'register' ? 'Cadastrar-se' : 'Entrar' ?>
    </button>

    <p class="sub" style="margin-top:1.2rem;margin-bottom:0;text-align:center">
      <?php if ($page === 'register'): ?>
        Já tem conta? <a href="<?= base_url('index.php?pg=login') ?>">Fazer login</a><br>
      <?php else: ?>
        Não tem conta? <a href="<?= base_url('index.php?pg=register') ?>">Cadastre-se aqui</a><br>
        Esqueceu a senha? Procure a portaria ou a administração.<br>
      <?php endif; ?>
      <a href="<?= base_url('home.php') ?>">← Voltar para o site</a>
    </p>
  </form>
</div>
</body>
</html>
