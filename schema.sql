-- =====================================================================
-- SGCE — Sistema de Gestão de Credenciais de Estágio (UP-Maputo)
-- Esquema da base de dados
-- ---------------------------------------------------------------------

-- Cria a ESTRUTURA (tabelas) e os dados de REFERENCIA (grupos/papeis).
CREATE DATABASE IF NOT EXISTS sgce_estagios
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sgce_estagios;

-- ---------------------------------------------------------------------
-- Grupos / papeis de utilizador (com permissoes em JSON)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS grupos (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(50)  NOT NULL,
    permissions  TEXT         NOT NULL          
) ENGINE=InnoDB;

-- Dados de referencia (necessarios para o sistema funcionar)
INSERT INTO grupos (id, name, permissions) VALUES
    (1, 'estudante',   '{"user":1,"coordenador":0}'),
    (2, 'coordenador', '{"user":1,"coordenador":1}');

-- ---------------------------------------------------------------------
-- Utilizadores (estudantes e coordenadores)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilizadores (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(150) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,  
    password       VARCHAR(255) NOT NULL,          -- hash (Hash::criar)
    genero         VARCHAR(20),
    cod_estudante  VARCHAR(20)  UNIQUE,
    curso          VARCHAR(100),
    ano_academico  VARCHAR(20),

    -- Campos de completude de perfil (preenchidos apos o registo)
    bi_numero      VARCHAR(30),
    bi_data        DATE,
    bi_local       VARCHAR(100),
    nome_pai       VARCHAR(150),
    nome_mae       VARCHAR(150),
    habilitacao    VARCHAR(100),

    tema           VARCHAR(20)  DEFAULT 'claro',   -- preferencia de tema (claro/escuro)
    groupId        INT          NOT NULL DEFAULT 1,

    CONSTRAINT fk_utilizadores_grupo
        FOREIGN KEY (groupId) REFERENCES grupos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Sessoes persistentes ("lembrar-me")
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users_session (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id  INT          NOT NULL,
    hash     VARCHAR(255) NOT NULL,

    CONSTRAINT fk_session_user
        FOREIGN KEY (user_id) REFERENCES utilizadores(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Pedidos de credencial de estagio
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pedidos (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT          NOT NULL,
    empresa          VARCHAR(200) NOT NULL,
    tipo_estagio     VARCHAR(100),
    duracao          VARCHAR(50),
    cargo            VARCHAR(150),
    tema             VARCHAR(255),
    estado           ENUM('submetido','emitido','rejeitado') NOT NULL DEFAULT 'submetido',
    emitido          TINYINT(1)   NOT NULL DEFAULT 0,   -- credencial gerada?
    recolha_dados    TINYINT(1)   NOT NULL DEFAULT 0,
    nao_avaliativo   TINYINT(1)   NOT NULL DEFAULT 0,
    motivo_rejeicao  TEXT,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_pedido_user
        FOREIGN KEY (user_id) REFERENCES utilizadores(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
