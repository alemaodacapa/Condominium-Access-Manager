
    </main>
    <footer class="foot">
      <div class="foot-sitemap">
        <div class="foot-col">
          <h4>Acesso &amp; Cadastro</h4>
          <a href="<?= base_url('index.php?pg=login') ?>">🔐 Login Geral</a>
          <a href="<?= base_url('index.php?pg=register') ?>">📝 Criar Conta / Cadastrar-se</a>
        </div>
        <div class="foot-col">
          <h4>Dashboards por Perfil</h4>
          <a href="<?= base_url('index.php?pg=login&perfil=morador') ?>">🏠 Painel do Morador</a>
          <a href="<?= base_url('index.php?pg=login&perfil=portaria') ?>">🛡️ Painel da Portaria</a>
          <a href="<?= base_url('index.php?pg=login&perfil=administracao') ?>">🏛️ Painel da Administração</a>
          <a href="<?= base_url('index.php?pg=login&perfil=gerencia') ?>">📊 Painel da Gerência Geral</a>
          <a href="<?= base_url('index.php?pg=login&perfil=ti') ?>">💻 Painel da Equipe de TI</a>
        </div>
        <div class="foot-col">
          <h4>Serviços</h4>
          <a href="<?= base_url('index.php?pg=login&perfil=prestador') ?>">🛠️ Portal do Prestador de Serviços</a>
          <a href="<?= base_url('index.php?pg=login&perfil=visitante') ?>">🧍 Acesso de Visitantes</a>
          <a href="<?= base_url('index.php?pg=login&perfil=funcionario') ?>">🧑‍💼 Área do Funcionário</a>
          <a href="<?= base_url('index.php?pg=login&perfil=rh') ?>">👔 Portal de Recursos Humanos</a>
        </div>
        <div class="foot-col">
          <h4>Módulos</h4>
          <a href="<?= base_url('pages/cftv/index.php') ?>">📹 CFTV – Câmeras</a>
          <a href="<?= base_url('pages/gates/index.php') ?>">🚧 Cancelas (Controle Remoto)</a>
          <a href="<?= base_url('pages/packages/index.php') ?>">📦 Mercadorias Verificáveis</a>
          <a href="<?= base_url('pages/support/index.php') ?>">🆘 Suporte ao Morador</a>
        </div>
      </div>
      <div class="foot-bottom">
        <?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> · © <?= date('Y') ?> portariaprotech.com.br · Todos os direitos reservados.
      </div>
    </footer>
  </div>
</div>
<div id="toast-root"></div>
<script src="<?= base_url('js/app.js') ?>"></script>
<?= $scripts ?? '' ?>
</body>
</html>
