-- BANCO DO MicroJobs — UM ARQUIVO SÓ (cria do zero OU atualiza um banco antigo)
--
-- Como usar: phpMyAdmin > aba "Importar" (ou aba SQL > colar tudo) > Executar.
--   * Banco novo:      cria o banco microvibe_db e todas as tabelas.
--   * Banco antigo:    mantém os dados e só acrescenta o que estiver faltando.
--   * Pode rodar quantas vezes quiser, sem problema.
-- Requer MariaDB (o do XAMPP), por causa de "ADD COLUMN IF NOT EXISTS". O MySQL puro não aceita essa sintaxe:
-- nele, use só a PARTE 1 (criação) em banco novo.

CREATE DATABASE IF NOT EXISTS microvibe_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE microvibe_db;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('profissional', 'empresa') NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    email_verificado TINYINT(1) NOT NULL DEFAULT 1,
    aceite_termos_em DATETIME NULL,
    token_verificacao CHAR(64) NULL,
    token_expira DATETIME NULL,
    reset_token CHAR(64) NULL,
    reset_expira DATETIME NULL,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS profissionais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    nome_completo VARCHAR(150) NOT NULL,
    cpf VARCHAR(14) NOT NULL UNIQUE,
    area_atuacao VARCHAR(100) NOT NULL,
    resumo TEXT,
    escolaridade VARCHAR(40),
    experiencias TEXT,
    disponibilidade VARCHAR(100),
    curriculo_path VARCHAR(255),
    foto_avatar VARCHAR(255),
    telefone VARCHAR(20) NOT NULL,
    cep VARCHAR(10) NOT NULL,
    rua VARCHAR(150),
    numero_complemento VARCHAR(100),
    bairro VARCHAR(100),
    cidade VARCHAR(100) NOT NULL,
    uf CHAR(2) NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS empresas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    cnpj VARCHAR(18) NULL UNIQUE,
    razao_social VARCHAR(150) NULL,
    tem_cnpj TINYINT(1) NOT NULL DEFAULT 1,
    cnpj_verificado TINYINT(1) NOT NULL DEFAULT 0,
    nome_fantasia VARCHAR(150) NOT NULL,
    segmento VARCHAR(100) NOT NULL,
    logo_path VARCHAR(255),
    descricao_cultura TEXT,
    telefone VARCHAR(20) NOT NULL,
    cep VARCHAR(10) NOT NULL,
    rua VARCHAR(150),
    numero_complemento VARCHAR(100),
    bairro VARCHAR(100),
    cidade VARCHAR(100) NOT NULL,
    uf CHAR(2) NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vagas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    faixa_salarial VARCHAR(100),
    localizacao VARCHAR(150) NOT NULL,
    modalidade ENUM('Presencial', 'Híbrido', 'Remoto') NOT NULL DEFAULT 'Presencial',
    descricao TEXT NOT NULL,
    categoria VARCHAR(40) DEFAULT 'Outros',
    tipo_contrato VARCHAR(20) NOT NULL DEFAULT 'CLT',
    jornada VARCHAR(100),
    quantidade INT NOT NULL DEFAULT 1,
    cep VARCHAR(9),
    endereco VARCHAR(200),
    requisitos TEXT,
    beneficios TEXT,
    prazo_inscricao DATE NULL,
    whatsapp VARCHAR(20),
    status ENUM('Aberta', 'Encerrada', 'Suspensa') DEFAULT 'Aberta',
    data_publicacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS candidaturas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vaga_id INT NOT NULL,
    profissional_id INT NOT NULL,
    data_candidatura TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) NOT NULL DEFAULT 'Enviada',
    mensagem VARCHAR(300),
    visto_em DATETIME NULL,
    atualizado_em DATETIME NULL,
    UNIQUE KEY candidatura_unica (vaga_id, profissional_id),
    FOREIGN KEY (vaga_id) REFERENCES vagas(id) ON DELETE CASCADE,
    FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tentativas_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    data_tentativa TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email, data_tentativa),
    INDEX idx_ip (ip, data_tentativa)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS denuncias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vaga_id INT NOT NULL,
    profissional_id INT NOT NULL,
    motivo VARCHAR(40) NOT NULL,
    descricao VARCHAR(500),
    data_denuncia TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_denuncia (vaga_id, profissional_id),
    FOREIGN KEY (vaga_id) REFERENCES vagas(id) ON DELETE CASCADE,
    FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- PARTE 2 (só MariaDB): ATUALIZAÇÃO DE BANCOS ANTIGOS (não faz nada se já estiver atualizado)
-- ---------------------------------------------------------------

ALTER TABLE vagas
  ADD COLUMN IF NOT EXISTS categoria VARCHAR(40) DEFAULT 'Outros',
  ADD COLUMN IF NOT EXISTS tipo_contrato VARCHAR(20) NOT NULL DEFAULT 'CLT',
  ADD COLUMN IF NOT EXISTS jornada VARCHAR(100),
  ADD COLUMN IF NOT EXISTS quantidade INT NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS cep VARCHAR(9),
  ADD COLUMN IF NOT EXISTS endereco VARCHAR(200),
  ADD COLUMN IF NOT EXISTS requisitos TEXT,
  ADD COLUMN IF NOT EXISTS beneficios TEXT,
  ADD COLUMN IF NOT EXISTS prazo_inscricao DATE NULL,
  ADD COLUMN IF NOT EXISTS whatsapp VARCHAR(20);
ALTER TABLE vagas MODIFY status ENUM('Aberta', 'Encerrada', 'Suspensa') DEFAULT 'Aberta';

ALTER TABLE usuarios
  ADD COLUMN IF NOT EXISTS email_verificado TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS aceite_termos_em DATETIME NULL,
  ADD COLUMN IF NOT EXISTS token_verificacao CHAR(64) NULL,
  ADD COLUMN IF NOT EXISTS token_expira DATETIME NULL,
  ADD COLUMN IF NOT EXISTS reset_token CHAR(64) NULL,
  ADD COLUMN IF NOT EXISTS reset_expira DATETIME NULL;

ALTER TABLE empresas
  MODIFY cnpj VARCHAR(18) NULL,
  MODIFY razao_social VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS tem_cnpj TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS cnpj_verificado TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE candidaturas MODIFY status VARCHAR(20) NOT NULL DEFAULT 'Enviada';
UPDATE candidaturas SET status = 'Enviada' WHERE status = 'Inscrito';
UPDATE candidaturas SET status = 'Em análise' WHERE status = 'Em Análise';
UPDATE candidaturas SET status = 'Entrevista' WHERE status = 'Aprovado';
UPDATE candidaturas SET status = 'Não selecionado' WHERE status = 'Reprovado';
ALTER TABLE candidaturas
  ADD COLUMN IF NOT EXISTS mensagem VARCHAR(300) NULL,
  ADD COLUMN IF NOT EXISTS visto_em DATETIME NULL,
  ADD COLUMN IF NOT EXISTS atualizado_em DATETIME NULL;

ALTER TABLE profissionais
  ADD COLUMN IF NOT EXISTS escolaridade VARCHAR(40) NULL,
  ADD COLUMN IF NOT EXISTS experiencias TEXT NULL,
  ADD COLUMN IF NOT EXISTS disponibilidade VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS curriculo_path VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS foto_avatar VARCHAR(255) NULL;

-- ---------------------------------------------------------------
-- CONSULTAS DE APOIO (execute manualmente quando precisar)
-- ---------------------------------------------------------------
-- SELECT * FROM usuarios;
-- SELECT u.id, u.email, u.tipo, p.nome_completo, p.cidade
--   FROM usuarios u JOIN profissionais p ON p.usuario_id = u.id;
-- SELECT u.id, u.email, e.nome_fantasia, e.cnpj
--   FROM usuarios u JOIN empresas e ON e.usuario_id = u.id;
-- SELECT v.*, e.nome_fantasia FROM vagas v JOIN empresas e ON e.id = v.empresa_id;
-- UPDATE profissionais SET cidade = 'São Paulo' WHERE id = 1;
-- DELETE FROM usuarios WHERE id = 1;  -- remove também profissional/empresa em cascata
