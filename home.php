<?php
/**
 * CAM – Página inicial pública (landing page).
 * Visitantes não logados veem esta página; logados vão direto ao dashboard.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
session_start_secure();

if (is_logged_in()) {
    redirect(base_url('dashboard.php'));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Portaria ProTech – Controle de acesso inteligente para condomínios: moradores, visitantes, prestadores, encomendas, CFTV e cancelas automatizadas.">
<title>Portaria ProTech – Controle de Acesso Inteligente para Condomínios</title>
<link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
<style>
/* ===== Landing Page ===== */
.lp-body{background:#0f172a;color:#e2e8f0;font-family:'Segoe UI',system-ui,-apple-system,Roboto,sans-serif}
.lp-wrap{max-width:1140px;margin:0 auto;padding:0 1.4rem}

/* Topbar */
.lp-top{position:sticky;top:0;z-index:60;background:rgba(15,23,42,.92);backdrop-filter:blur(8px);border-bottom:1px solid #1e293b}
.lp-top-inner{display:flex;align-items:center;justify-content:space-between;height:64px}
.lp-logo{display:flex;align-items:center;gap:.6rem;font-weight:700;color:#fff;font-size:1.05rem}
.lp-logo-badge{background:#2563eb;color:#fff;font-weight:800;border-radius:8px;padding:.35rem .6rem;letter-spacing:.5px;font-size:.9rem}
.lp-nav{display:flex;align-items:center;gap:1.4rem}
.lp-nav a{color:#94a3b8;font-size:.92rem;transition:.15s}
.lp-nav a:hover{color:#fff}
.lp-btn{display:inline-flex;align-items:center;gap:.5rem;background:#2563eb;color:#fff;font-weight:600;border:none;border-radius:8px;padding:.6rem 1.2rem;font-size:.92rem;cursor:pointer;transition:.15s}
.lp-btn:hover{background:#1e40af}
.lp-btn-outline{background:transparent;border:1px solid #334155;color:#cbd5e1}
.lp-btn-outline:hover{border-color:#2563eb;color:#fff;background:#1e293b}
.lp-btn-lg{padding:.85rem 1.8rem;font-size:1.02rem;border-radius:10px}

/* Hero */
.lp-hero{padding:5.5rem 0 4.5rem;text-align:center;background:
  radial-gradient(ellipse 60% 50% at 50% -10%,rgba(37,99,235,.35),transparent),
  radial-gradient(ellipse 40% 40% at 85% 20%,rgba(22,163,74,.12),transparent)}
.lp-kicker{display:inline-block;background:#1e293b;border:1px solid #334155;color:#60a5fa;font-size:.78rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;border-radius:999px;padding:.4rem 1rem;margin-bottom:1.4rem}
.lp-hero h1{font-size:clamp(2rem,5vw,3.4rem);line-height:1.15;color:#fff;font-weight:800;margin-bottom:1.2rem}
.lp-hero h1 span{background:linear-gradient(90deg,#60a5fa,#34d399);-webkit-background-clip:text;background-clip:text;color:transparent}
.lp-hero p{max-width:640px;margin:0 auto 2.2rem;color:#94a3b8;font-size:1.1rem;line-height:1.7}
.lp-hero-actions{display:flex;gap:1rem;justify-content:center;flex-wrap:wrap}
.lp-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-top:4rem}
.lp-stat{background:#1e293b;border:1px solid #334155;border-radius:14px;padding:1.4rem 1rem;text-align:center}
.lp-stat b{display:block;font-size:1.9rem;color:#fff}
.lp-stat small{color:#64748b;font-size:.82rem}

/* Sections */
.lp-section{padding:4.5rem 0}
.lp-section-alt{background:#0b1220}
.lp-head{text-align:center;max-width:680px;margin:0 auto 3rem}
.lp-head h2{font-size:clamp(1.5rem,3.5vw,2.2rem);color:#fff;margin-bottom:.8rem}
.lp-head p{color:#94a3b8;line-height:1.7}

/* Feature grid */
.lp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.3rem}
.lp-card{background:#1e293b;border:1px solid #334155;border-radius:16px;padding:1.6rem;transition:.2s}
.lp-card:hover{transform:translateY(-4px);border-color:#2563eb}
.lp-card-icon{width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin-bottom:1.1rem;background:rgba(37,99,235,.15)}
.lp-card h3{color:#fff;font-size:1.08rem;margin-bottom:.55rem}
.lp-card p{color:#94a3b8;font-size:.92rem;line-height:1.65}

/* Perfis */
.lp-role{display:flex;gap:1rem;align-items:flex-start;background:#1e293b;border:1px solid #334155;border-radius:14px;padding:1.3rem}
.lp-role-icon{font-size:1.7rem;line-height:1}
.lp-role h4{color:#fff;margin-bottom:.35rem;font-size:1rem}
.lp-role p{color:#94a3b8;font-size:.88rem;line-height:1.6}

/* CTA final */
.lp-cta{text-align:center;background:linear-gradient(135deg,#1e40af,#2563eb 55%,#16a34a);border-radius:22px;padding:3.2rem 1.6rem;margin:0 1.4rem}
.lp-cta h2{color:#fff;font-size:clamp(1.4rem,3vw,2rem);margin-bottom:.8rem}
.lp-cta p{color:rgba(255,255,255,.85);margin-bottom:1.8rem}
.lp-cta .lp-btn{background:#fff;color:#1e40af}
.lp-cta .lp-btn:hover{background:#e2e8f0}

/* Footer */
.lp-foot{border-top:1px solid #1e293b;padding:2.2rem 0;text-align:center;color:#64748b;font-size:.85rem}
.lp-foot a{color:#94a3b8}
.lp-foot a:hover{color:#fff}

@media(max-width:720px){
  .lp-nav a:not(.lp-btn){display:none}
  .lp-hero{padding:3.5rem 0 3rem}
}
</style>
</head>
<body class="lp-body">

<!-- Topbar -->
<header class="lp-top">
  <div class="lp-wrap lp-top-inner">
    <a class="lp-logo" href="<?= base_url('home.php') ?>">
      <span class="lp-logo-badge">P·P</span> Portaria ProTech
    </a>
    <nav class="lp-nav">
      <a href="#recursos">Recursos</a>
      <a href="#perfis">Perfis</a>
      <a href="#seguranca">Segurança</a>
      <a class="lp-btn" href="<?= base_url('index.php') ?>">🔒 Entrar</a>
    </nav>
  </div>
</header>

<!-- Hero -->
<section class="lp-hero">
  <div class="lp-wrap">
    <span class="lp-kicker">Gestão condominial completa</span>
    <h1>Controle de acesso <span>inteligente</span><br>para o seu condomínio</h1>
    <p>Registro de moradores, visitantes e prestadores, recebimento verificável de encomendas,
       suporte ao morador, CFTV e acionamento remoto de cancelas — tudo em uma única plataforma web.</p>
    <div class="lp-hero-actions">
      <a class="lp-btn lp-btn-lg" href="<?= base_url('index.php') ?>">🔒 Acessar o sistema</a>
      <a class="lp-btn lp-btn-lg lp-btn-outline" href="#recursos">Conhecer os recursos</a>
    </div>

    <div class="lp-stats">
      <div class="lp-stat"><b>24/7</b><small>Portaria digital</small></div>
      <div class="lp-stat"><b>6+</b><small>Perfis de acesso</small></div>
      <div class="lp-stat"><b>CFTV</b><small>Monitoramento ao vivo</small></div>
      <div class="lp-stat"><b>API</b><small>Cancelas automatizadas</small></div>
    </div>
  </div>
</section>

<!-- Recursos -->
<section class="lp-section" id="recursos">
  <div class="lp-wrap">
    <div class="lp-head">
      <h2>Tudo que a portaria precisa, em um só lugar</h2>
      <p>Módulos integrados que cobrem a operação diária do condomínio e a gestão administrativa.</p>
    </div>
    <div class="lp-grid">
      <div class="lp-card">
        <div class="lp-card-icon">🏠</div>
        <h3>Moradores</h3>
        <p>Cadastro de moradores e unidades, autorização de acessos, consulta de encomendas e comunicação direta com a administração.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">🧰</div>
        <h3>Prestadores de Serviço</h3>
        <p>Registro com documento, empresa, CRPP quando aplicável, validade de acesso e histórico completo de entradas e saídas.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">🚗</div>
        <h3>Visitantes</h3>
        <p>Pré-autorização pelo morador, QR Code de acesso, controle de vagas e relatório de permanência.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">📦</div>
        <h3>Encomendas Verificáveis</h3>
        <p>Recebimento com foto do pacote, rastreio, notificação ao morador e retirada registrada com assinatura digital.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">🎥</div>
        <h3>CFTV</h3>
        <p>Página dedicada para visualização das câmeras do condomínio, com organização por setor e registro de ocorrências.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">⛓️</div>
        <h3>Cancelas Remotas</h3>
        <p>Comandos de abrir, fechar e cancelar via API dos fabricantes de cancelas automatizadas, com trilha de auditoria.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">🆘</div>
        <h3>Suporte ao Morador</h3>
        <p>Abertura e acompanhamento de chamados com prioridade, prazos e avaliação do atendimento prestado.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">👥</div>
        <h3>RH &amp; Escalas</h3>
        <p>Gestão da equipe de portaria: funcionários, escalas, documentos e indicadores para a administração.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">📊</div>
        <h3>Relatórios</h3>
        <p>Dashboards e relatórios de movimentação, produtividade da equipe e estatísticas de acesso do condomínio.</p>
      </div>
    </div>
  </div>
</section>

<!-- Perfis -->
<section class="lp-section lp-section-alt" id="perfis">
  <div class="lp-wrap">
    <div class="lp-head">
      <h2>Um painel para cada perfil</h2>
      <p>Cada usuário vê exatamente o que precisa — com segurança e simplicidade.</p>
    </div>
    <div class="lp-grid">
      <div class="lp-role">
        <div class="lp-role-icon">🏠</div>
        <div><h4>Morador</h4><p>Dashboard próprio: autorizar visitantes, acompanhar encomendas, abrir chamados de suporte e consultar avisos.</p></div>
      </div>
      <div class="lp-role">
        <div class="lp-role-icon">🛡️</div>
        <div><h4>Portaria</h4><p>Operação de entrada e saída, cadastro rápido, recebimento de mercadorias e acionamento de cancelas.</p></div>
      </div>
      <div class="lp-role">
        <div class="lp-role-icon">🧰</div>
        <div><h4>Prestador</h4><p>Carteira digital com credenciais, agendamentos aprovados e histórico das próprias visitas.</p></div>
      </div>
      <div class="lp-role">
        <div class="lp-role-icon">💼</div>
        <div><h4>Administração / Síndico</h4><p>Visão gerencial: relatórios, RH da equipe, aprovações de cadastros e auditoria completa.</p></div>
      </div>
      <div class="lp-role">
        <div class="lp-role-icon">🖥️</div>
        <div><h4>Equipe Técnica TI</h4><p>Gerência geral do site: configurações, integrações de API, usuários e manutenção do sistema.</p></div>
      </div>
      <div class="lp-role">
        <div class="lp-role-icon">📦</div>
        <div><h4>Transportadora</h4><p>Entrega registrada com código de verificação, reduzindo erros e extravios na portaria.</p></div>
      </div>
    </div>
  </div>
</section>

<!-- Segurança -->
<section class="lp-section" id="seguranca">
  <div class="lp-wrap">
    <div class="lp-head">
      <h2>Segurança em primeiro lugar</h2>
      <p>Acesso restrito e auditado, do clique à câmera.</p>
    </div>
    <div class="lp-grid">
      <div class="lp-card">
        <div class="lp-card-icon">🔐</div>
        <h3>Autenticação protegida</h3>
        <p>Sessões seguras, proteção contra CSRF e senhas com hash forte. Cadastros novos passam por aprovação.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">📝</div>
        <h3>Trilha de auditoria</h3>
        <p>Toda ação relevante fica registrada: quem fez, o quê e quando — essencial para investigações e LGPD.</p>
      </div>
      <div class="lp-card">
        <div class="lp-card-icon">🧭</div>
        <h3>Permissões granulares</h3>
        <p>Controle por perfil: portaria, administração, TI, morador e prestador enxergam apenas o que lhes cabe.</p>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="lp-section">
  <div class="lp-wrap">
    <div class="lp-cta">
      <h2>Pronto para modernizar sua portaria?</h2>
      <p>Acesse o sistema com suas credenciais ou solicite seu cadastro junto à administração do condomínio.</p>
      <a class="lp-btn lp-btn-lg" href="<?= base_url('index.php') ?>">🔒 Ir para o login</a>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="lp-foot">
  <div class="lp-wrap">
    <p><strong style="color:#cbd5e1">Portaria ProTech</strong> · Controle de acesso condominial</p>
    <p>© <?= date('Y') ?> <?= e(APP_NAME) ?> — Todos os direitos reservados ·
       <a href="<?= base_url('index.php') ?>">Login</a></p>
  </div>
</footer>

</body>
</html>
