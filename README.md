<p align="center"><img alt="cam-painel" src="https://cam.painelsummerside.com.br/img/computer-illustration.png"></p>

<h1 align="center">CAM – Painel de Gerenciamento Condominial</h1>

<p align="center">
  <img alt="GitHub commit activity" src="https://img.shields.io/github/commit-activity/m/seu-usuario/cam">
  <img alt="Latest version" src="https://img.shields.io/github/v/release/seu-usuario/cam.svg" alt="Latest version">
</p>

<p align="center">
  O **CAM** (Controle Administrativo Modular) é uma plataforma para gestão condominial. Com recursos como cadastro de moradores, visitantes, pacotes e serviços, ele centraliza todas as informações e relatórios em um único painel digital, facilitando o dia a dia do porteiro e da administração.
</p>

<p align="center">
  <a href="https://cam.painelsummerside.com.br/index.php">Login</a> •
  <a href="https://cam.painelsummerside.com.br/dashboard.php">Dashboard</a> •
  <a href="https://cam.painelsummerside.com.br/pages/residents/add.php">Cadastrar Morador</a> •
  <a href="https://cam.painelsummerside.com.br/pages/visitors/add.php">Registrar Visitante</a> •
  <a href="https://cam.painelsummerside.com.br/pages/services/add.php">Registrar Serviço</a> •
  <a href="https://cam.painelsummerside.com.br/pages/reports/packages.php">Relatório</a>
</p>

<h3 align="center">Versão: 1.0</h3>

---

<h2 align="center">📦 Funcionalidades</h2>

- [x] Login e autenticação com sessões seguras
- [x] Cadastro de moradores com upload de imagem
- [x] Registro de visitantes vinculados aos moradores
- [x] Recebimento de pacotes e histórico de entregas
- [x] Relatórios de visitas e entregas
- [x] Registro de prestadores de serviço
- [x] Dashboard com visão geral
- [ ] Controle por níveis de acesso (Admin/Porteiro)
- [ ] Integração com WebCam (modo leitura)

---

<h2 align="center">📁 Estrutura do Projeto</h2>


---

## 🚀 Deploy — portariaprotech.com.br (Hostinger via SSH)

### 1. Chave SSH (já gerada neste ambiente)
- Privada: `~/.ssh/portariaprotech_ed25519` (NUNCA sai daqui)
- Pública: adicione no hPanel → **Segurança → SSH Keys** (cole o conteúdo de `.pub`)

### 2. Dados de acesso SSH da Hostinger
Encontre em hPanel → **Site → Detalhes do plano → Acesso SSH**:
- Usuário: normalmente `u<id>` (ex.: `u103709884`)
- Host: `portariaprotech.com.br` (ou IP do servidor)
- Porta: **65002** (padrão Hostinger)

Teste: `ssh -p 65002 -i ~/.ssh/portariaprotech_ed25519 u<id>@portariaprotech.com.br`

### 3. Banco de dados (hPanel → Sites → Bancos de dados MySQL)
Crie banco + usuário e rode o schema:
```bash
mysql -h localhost -u u<id>_admin -p u<id>_cam < database/db.sql
```

### 4. Configuração local (fora do Git)
```bash
cp config/config.local.example.php config/config.local.php   # preencha credenciais do MySQL
```

### 5. Deploy automatizado
```bash
./deploy.sh u<id>@portariaprotech.com.br 65002
```

### 6. DNS
No Registro.br, aponte para os nameservers da Hostinger (`ns1.dns-parking.com`, `ns2.dns-parking.com`) ou crie registro A para o IP do servidor. SSL automático: hPanel → **Segurança → SSL**.
