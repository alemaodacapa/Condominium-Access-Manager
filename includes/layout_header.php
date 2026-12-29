<?php
/**
 * Layout base: sidebar + header. As páginas definem $pageTitle e
 * fazem include deste arquivo; o conteúdo é injetado via output buffering
 * pela função render_layout().
 */

declare(strict_types=1);

if (!defined('APP_NAME')) {
    require_once dirname(__DIR__) . '/includes/auth.php';
}
session_start_secure();
$u = current_user();
$role = $u['role'] ?? '';

/** Menu por perfil */
$menu = [
    ['dashboard.php', '🏠', 'Painel Inicial', null],
    ['pages/residents/index.php', '🏢', 'Moradores', ['admin','manager','reception','hr']],
    ['pages/general/index.php', '📇', 'Cadastro Geral', ['admin','manager','reception','hr']],
    ['pages/visitors/index.php', '🧍', 'Visitantes', ['admin','manager','reception','resident']],
    ['pages/services/index.php', '🛠️', 'Prestadores de Serviço', ['admin','manager','reception','hr']],
    ['pages/packages/index.php', '📦', 'Mercadorias / Encomendas', ['admin','manager','reception','resident']],
    ['pages/cftv/index.php', '📹', 'CFTV – Câmeras', ['admin','manager','reception']],
    ['pages/gates/index.php', '🚧', 'Cancelas (Controle Remoto)', ['admin','manager','reception']],
    ['pages/support/index.php', '🆘', 'Suporte ao Morador', ['admin','manager','reception','resident','staff']],
    ['pages/hr/index.php', '👔', 'Recursos Humanos', ['admin','manager','hr']],
    ['pages/staff/index.php', '🧑‍💼', 'Funcionários', ['admin','manager','hr','reception']],
    ['pages/reports/index.php', '📊', 'Relatórios', ['admin','manager','reception','hr']],
    ['pages/admin/index.php', '⚙️', 'Administração do Site', ['admin','manager']],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Painel') ?> – <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
<script>window.CAM_BASE = '<?= base_url() ?>';window.CAM_CSRF = '<?= csrf_token() ?>';</script>
</head>
<body>
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <span class="brand-logo">CAM</span>
      <span class="brand-name">Painel Condominial</span>
    </div>
    <nav>
      <?php foreach ($menu as [$href, $icon, $label, $roles]): ?>
        <?php if ($roles === null || in_array($role, $roles, true)): ?>
          <a class="nav-item <?= strpos($_SERVER['SCRIPT_NAME'], $href) !== false ? 'active' : '' ?>"
             href="<?= base_url($href) ?>">
            <span class="nav-icon"><?= $icon ?></span><span><?= e($label) ?></span>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a class="nav-item" href="<?= base_url('logout.php') ?>">🚪 Sair</a>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="burger" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <h1 class="page-title"><?= e($pageTitle ?? 'Painel') ?></h1>
      <div class="user-chip" title="<?= e(role_label($role)) ?>">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'] ?? '?', 0, 1))) ?></span>
        <span class="user-meta">
          <strong><?= e($u['name'] ?? '') ?></strong>
          <small><?= e(role_label($role)) ?></small>
        </span>
      </div>
    </header>

    <main class="content">
