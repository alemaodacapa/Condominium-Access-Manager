-- ============================================================
-- CAM – Controle Administrativo Modular (MySQL / Hostinger)
-- Execute via phpMyAdmin do hPanel ou linha de comando.
-- Charset: utf8mb4  |  Engine: InnoDB
-- ============================================================

SET NAMES utf8mb4;

-- ---------- Usuários do sistema (todos os perfis) ----------
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','hr','reception','staff','resident') NOT NULL DEFAULT 'resident',
  resident_id INT UNSIGNED DEFAULT NULL,          -- vínculo se for morador
  photo VARCHAR(255) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Cadastro geral (pessoas/contatos gerais) ----------
CREATE TABLE IF NOT EXISTS contacts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL,
  doc VARCHAR(30) DEFAULT NULL,                    -- CPF/CNPJ
  phone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  category ENUM('morador','ex_morador','familiar','locatario','funcionario','prestador','visitante','outro') DEFAULT 'outro',
  notes TEXT,
  photo VARCHAR(255) DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_contacts_name (name),
  INDEX idx_contacts_cat (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Unidades / imóveis ----------
CREATE TABLE IF NOT EXISTS units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  block VARCHAR(20) NOT NULL,                      -- Torre/Bloco
  number VARCHAR(20) NOT NULL,                     -- Apto/Casa
  kind ENUM('apartamento','casa','comercial','garagem') DEFAULT 'apartamento',
  owner_name VARCHAR(140) DEFAULT NULL,
  notes TEXT,
  UNIQUE KEY uq_unit (block, number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Moradores ----------
CREATE TABLE IF NOT EXISTS residents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(140) NOT NULL,
  doc VARCHAR(30) DEFAULT NULL,
  birth_date DATE DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  vehicle_plate VARCHAR(10) DEFAULT NULL,
  relation ENUM('proprietario','cnpj_proprietario','inquilino','familiar','funcionario_domestico') DEFAULT 'proprietario',
  status ENUM('ativo','inativo') DEFAULT 'ativo',
  photo VARCHAR(255) DEFAULT NULL,
  document_file VARCHAR(255) DEFAULT NULL,         -- comprovante (pdf/img)
  notes TEXT,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE SET NULL,
  INDEX idx_res_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Visitantes ----------
CREATE TABLE IF NOT EXISTS visitors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(140) NOT NULL,
  doc VARCHAR(30) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  purpose VARCHAR(160) DEFAULT NULL,
  vehicle_plate VARCHAR(10) DEFAULT NULL,
  photo VARCHAR(255) DEFAULT NULL,
  status ENUM('agendado','em_visita','saiu','cancelado') DEFAULT 'agendado',
  scheduled_at DATETIME DEFAULT NULL,
  entry_at DATETIME DEFAULT NULL,
  exit_at DATETIME DEFAULT NULL,
  registered_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL,
  INDEX idx_vis_status (status),
  INDEX idx_vis_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Prestadores de serviço ----------
CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company VARCHAR(160) NOT NULL,
  cnpj_cpf VARCHAR(30) DEFAULT NULL,
  responsible VARCHAR(140) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  trade VARCHAR(80) DEFAULT NULL,                  -- eletricista, encanador...
  resident_id INT UNSIGNED DEFAULT NULL,           -- quem contratou (opcional)
  work_order VARCHAR(60) DEFAULT NULL,             -- nº da OS
  photo VARCHAR(255) DEFAULT NULL,                 -- foto do profissional p/ verificação
  document_file VARCHAR(255) DEFAULT NULL,         -- CRF/laudo/credencial
  status ENUM('agendado','em_andamento','concluido','cancelado') DEFAULT 'agendado',
  scheduled_at DATETIME DEFAULT NULL,
  entry_at DATETIME DEFAULT NULL,
  exit_at DATETIME DEFAULT NULL,
  notes TEXT,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL,
  INDEX idx_svc_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Mercadorias / encomendas verificáveis ----------
CREATE TABLE IF NOT EXISTS packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED DEFAULT NULL,
  recipient_name VARCHAR(140) NOT NULL,
  carrier VARCHAR(80) DEFAULT NULL,                -- transportadora
  tracking_code VARCHAR(60) DEFAULT NULL,
  description VARCHAR(180) DEFAULT NULL,
  kind ENUM('encomenda','correio','mercadoria','documentos','farmacia','food') DEFAULT 'encomenda',
  photo VARCHAR(255) DEFAULT NULL,                 -- foto da mercadoria na entrada
  signature_photo VARCHAR(255) DEFAULT NULL,       -- foto da assinatura/recebimento
  verified TINYINT(1) NOT NULL DEFAULT 0,          -- verificação na portaria
  status ENUM('recebido','notificado','entregue','devolvido') DEFAULT 'recebido',
  received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  delivered_at DATETIME DEFAULT NULL,
  received_by INT UNSIGNED DEFAULT NULL,
  FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL,
  INDEX idx_pkg_status (status),
  INDEX idx_pkg_track (tracking_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Chamados de suporte ao morador ----------
CREATE TABLE IF NOT EXISTS support_tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED DEFAULT NULL,
  requester_name VARCHAR(140) NOT NULL,
  contact VARCHAR(120) DEFAULT NULL,
  subject VARCHAR(180) NOT NULL,
  category ENUM('manutencao','portaria','administrativo','conflito','vaga','condominio','outro') DEFAULT 'outro',
  priority ENUM('baixa','media','alta','urgente') DEFAULT 'media',
  description TEXT NOT NULL,
  attachment VARCHAR(255) DEFAULT NULL,
  status ENUM('aberto','em_andamento','resolvido','cancelado') DEFAULT 'aberto',
  assigned_to INT UNSIGNED DEFAULT NULL,
  resolution TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL,
  INDEX idx_tk_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Mensagens internas do chamado ----------
CREATE TABLE IF NOT EXISTS ticket_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- RH: funcionários da empresa/condomínio ----------
CREATE TABLE IF NOT EXISTS employees (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL,
  doc VARCHAR(30) DEFAULT NULL,                    -- CPF
  ctps VARCHAR(30) DEFAULT NULL,
  role VARCHAR(120) DEFAULT NULL,                  -- cargo
  department VARCHAR(80) DEFAULT NULL,
  admission_date DATE DEFAULT NULL,
  termination_date DATE DEFAULT NULL,
  salary DECIMAL(10,2) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  photo VARCHAR(255) DEFAULT NULL,
  contract_file VARCHAR(255) DEFAULT NULL,
  status ENUM('ativo','afastado','ferias','desligado') DEFAULT 'ativo',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_emp_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- RH: documentos dos funcionários ----------
CREATE TABLE IF NOT EXISTS employee_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id INT UNSIGNED NOT NULL,
  kind VARCHAR(60) NOT NULL,                       -- ASO, CNH, certificado...
  expires_at DATE DEFAULT NULL,
  file VARCHAR(255) NOT NULL,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- CFTV: câmeras ----------
CREATE TABLE IF NOT EXISTS cameras (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  location VARCHAR(120) DEFAULT NULL,              -- Portaria, Garagem P1...
  provider ENUM('image','mjpeg','hls','embed') NOT NULL DEFAULT 'image',
  url VARCHAR(400) NOT NULL,                       -- URL do stream/snapshot/embed
  username VARCHAR(80) DEFAULT NULL,               -- auth básica (se houver)
  password VARCHAR(120) DEFAULT NULL,
  refresh_seconds INT NOT NULL DEFAULT 5,          -- p/ modo image (snapshot)
  online TINYINT(1) NOT NULL DEFAULT 1,
  notes VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Cancelas: fabricantes/provedores de API ----------
CREATE TABLE IF NOT EXISTS gate_providers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  brand VARCHAR(80) NOT NULL,                      -- Intelbras, Dadok, Phyx, genérica...
  api_url VARCHAR(400) DEFAULT NULL,
  api_key VARCHAR(255) DEFAULT NULL,
  api_secret VARCHAR(255) DEFAULT NULL,
  auth_type ENUM('none','api_key','bearer','basic') DEFAULT 'api_key',
  active TINYINT(1) NOT NULL DEFAULT 1,
  notes VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Cancelas: dispositivos ----------
CREATE TABLE IF NOT EXISTS gates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(120) NOT NULL,                      -- Cancela Veicular Principal
  location VARCHAR(120) DEFAULT NULL,
  device_id VARCHAR(120) DEFAULT NULL,             -- id/serial na API do fabricante
  channel VARCHAR(60) DEFAULT NULL,                -- relay/canal
  state ENUM('aberta','fechada','intermitente','desconhecido') DEFAULT 'desconhecido',
  last_action_at DATETIME DEFAULT NULL,
  last_action_by INT UNSIGNED DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (provider_id) REFERENCES gate_providers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Cancelas: histórico de comandos ----------
CREATE TABLE IF NOT EXISTS gate_commands (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gate_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  command ENUM('open','close','hold','cancel') NOT NULL,
  result ENUM('ok','erro','simulado') NOT NULL DEFAULT 'simulado',
  response TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (gate_id) REFERENCES gates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Auditoria geral ----------
CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  action VARCHAR(80) NOT NULL,
  entity VARCHAR(80) DEFAULT NULL,
  details VARCHAR(500) DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_user (user_id),
  INDEX idx_audit_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Dados iniciais
-- ============================================================
-- Senha padrão do admin: Admin@123  (TROQUE APÓS O PRIMEIRO LOGIN!)
INSERT INTO users (name, email, password_hash, role, active) VALUES
('Administrador', 'admin@portariaprotech.com.br',
 '$2y$10$J5LKh9aEP8xTMpJWvc24e.bDeZDA4JNmmXYOoLBK9EgvZAlyPuMiW', 'admin', 1);

-- Contas de teste por perfil (usuário: summerside.mercadoshops@gmail.com)
INSERT INTO users (name, email, password_hash, role, active) VALUES
('Summer Side (TI/Administração)', 'ti.portariaprotech@gmail.com', '$2y$10$ID5xGeuxZFj65c2bW2UYfeFwWSF..2vdSNKbCUPnFD/cNTKhDoSa2', 'admin', 1),
('Summer Side (Gerência Geral)', 'gerencia.portariaprotech@gmail.com', '$2y$10$ID5xGeuxZFj65c2bW2UYfeFwWSF..2vdSNKbCUPnFD/cNTKhDoSa2', 'manager', 1),
('Summer Side (Recursos Humanos)', 'rh.portariaprotech@gmail.com', '$2y$10$ID5xGeuxZFj65c2bW2UYfeFwWSF..2vdSNKbCUPnFD/cNTKhDoSa2', 'hr', 1),
('Summer Side (Portaria)', 'portaria.portariaprotech@gmail.com', '$2y$10$ID5xGeuxZFj65c2bW2UYfeFwWSF..2vdSNKbCUPnFD/cNTKhDoSa2', 'reception', 1),
('Summer Side (Funcionário/Prestador)', 'funcionario.portariaprotech@gmail.com', '$2y$10$ID5xGeuxZFj65c2bW2UYfeFwWSF..2vdSNKbCUPnFD/cNTKhDoSa2', 'staff', 1),
('Summer Side (Morador)', 'morador.portariaprotech@gmail.com', '$2y$10$ID5xGeuxZFj65c2bW2UYfeFwWSF..2vdSNKbCUPnFD/cNTKhDoSa2', 'resident', 1);

INSERT INTO units (block, number) VALUES
('Torre A', '11'), ('Torre A', '12'), ('Torre B', '21');

INSERT INTO gate_providers (brand, api_url, auth_type, active, notes) VALUES
('Genérica (HTTP)', 'https://sua-cancela.local/api', 'api_key', 1, 'Substitua pela URL real do controlador'),
('Intelbras', NULL, 'api_key', 0, 'Configure chave em config.local.php ou aqui'),
('Dadok', NULL, 'api_key', 0, 'Configure quando possuir a API');
