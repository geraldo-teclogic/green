-- =====================================================================
-- GREEN CONECTA - Estrutura do Banco de Dados
-- Banco alvo : gestorli_green
-- SGBD       : MySQL / MariaDB
-- Engine     : InnoDB / utf8mb4
-- =====================================================================
-- Observacao importante:
--   A tabela de funcionarios existente e `gestor_funcionarios`
--   (equivalente funcional ao "green_funcionarios" citado na especificacao).
--   Campos reais: id, nome, matricula, foto (longblob), datanasc.
--   Esta tabela NAO e alterada em nenhum momento.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Categorias das publicacoes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_categorias` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome`        VARCHAR(80)  NOT NULL,
  `slug`        VARCHAR(80)  NOT NULL,
  `descricao`   VARCHAR(255) NULL,
  `icone`       VARCHAR(60)  NULL COMMENT 'Nome do icone (Ionicons/MaterialCommunityIcons)',
  `cor`         VARCHAR(9)   NULL COMMENT 'Cor hex ex: #5d7e62',
  `ordem`       INT          NOT NULL DEFAULT 0,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_green_categorias_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Administradores do painel web
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome`          VARCHAR(120) NOT NULL,
  `email`         VARCHAR(160) NOT NULL,
  `senha_hash`    VARCHAR(255) NOT NULL,
  `nivel`         ENUM('administrador','editor','moderador') NOT NULL DEFAULT 'editor',
  `setor`         VARCHAR(80)  NULL COMMENT 'Setor responsavel exibido no feed',
  `ativo`         TINYINT(1)   NOT NULL DEFAULT 1,
  `ultimo_acesso` DATETIME     NULL,
  `tentativas`    INT          NOT NULL DEFAULT 0,
  `bloqueado_ate` DATETIME     NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_green_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Credenciais de acesso do funcionario (app mobile)
-- Tabela separada para NAO alterar gestor_funcionarios.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_usuario_credenciais` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `funcionario_id` INT(11)      NOT NULL,
  `senha_hash`     VARCHAR(255) NOT NULL,
  `ativo`          TINYINT(1)   NOT NULL DEFAULT 1,
  `must_change`    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Forcar troca de senha no 1o acesso',
  `ultimo_acesso`  DATETIME     NULL,
  `tentativas`     INT          NOT NULL DEFAULT 0,
  `bloqueado_ate`  DATETIME     NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_green_cred_funcionario` (`funcionario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tokens de autenticacao da API (mobile)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_tokens` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `funcionario_id` INT(11)      NOT NULL,
  `token_hash`     CHAR(64)     NOT NULL COMMENT 'SHA-256 do token',
  `dispositivo`    VARCHAR(160) NULL,
  `plataforma`     VARCHAR(20)  NULL,
  `expira_em`      DATETIME     NOT NULL,
  `revogado`       TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_green_tokens_hash` (`token_hash`),
  KEY `idx_green_tokens_func` (`funcionario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Noticias / publicacoes do feed
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_noticias` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo`             VARCHAR(180) NOT NULL,
  `resumo`             VARCHAR(300) NULL,
  `conteudo`           LONGTEXT     NULL,
  `imagem_capa`        VARCHAR(255) NULL,
  `categoria_id`       INT UNSIGNED NULL,
  `autor_id`           INT UNSIGNED NULL COMMENT 'green_admins.id',
  `setor`              VARCHAR(80)  NULL,
  `status`             ENUM('rascunho','agendado','publicado','arquivado') NOT NULL DEFAULT 'rascunho',
  `destaque`           TINYINT(1)   NOT NULL DEFAULT 0,
  `permitir_like`      TINYINT(1)   NOT NULL DEFAULT 1,
  `permitir_comentarios` TINYINT(1) NOT NULL DEFAULT 1,
  `data_publicacao`    DATETIME     NULL,
  `data_agendamento`   DATETIME     NULL,
  `data_expiracao`     DATETIME     NULL,
  `visualizacoes`      INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_green_noticias_status` (`status`),
  KEY `idx_green_noticias_pub` (`data_publicacao`),
  KEY `idx_green_noticias_cat` (`categoria_id`),
  KEY `idx_green_noticias_autor` (`autor_id`),
  CONSTRAINT `fk_green_noticias_categoria` FOREIGN KEY (`categoria_id`)
    REFERENCES `green_categorias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_green_noticias_autor` FOREIGN KEY (`autor_id`)
    REFERENCES `green_admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Midias adicionais da noticia (galeria de imagens/videos)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_noticias_midias` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `noticia_id` INT UNSIGNED NOT NULL,
  `tipo`       ENUM('imagem','video') NOT NULL DEFAULT 'imagem',
  `url`        VARCHAR(255) NOT NULL,
  `ordem`      INT          NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_green_midias_noticia` (`noticia_id`),
  CONSTRAINT `fk_green_midias_noticia` FOREIGN KEY (`noticia_id`)
    REFERENCES `green_noticias` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Curtidas
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_noticias_likes` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `noticia_id`     INT UNSIGNED NOT NULL,
  `funcionario_id` INT(11)      NOT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_green_like_unico` (`noticia_id`, `funcionario_id`),
  KEY `idx_green_like_func` (`funcionario_id`),
  CONSTRAINT `fk_green_like_noticia` FOREIGN KEY (`noticia_id`)
    REFERENCES `green_noticias` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Comentarios
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_noticias_comentarios` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `noticia_id`     INT UNSIGNED NOT NULL,
  `funcionario_id` INT(11)      NOT NULL,
  `comentario`     TEXT         NOT NULL,
  `status`         ENUM('ativo','oculto','excluido') NOT NULL DEFAULT 'ativo',
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_green_com_noticia` (`noticia_id`),
  KEY `idx_green_com_func` (`funcionario_id`),
  CONSTRAINT `fk_green_com_noticia` FOREIGN KEY (`noticia_id`)
    REFERENCES `green_noticias` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Controle de exibicao anual da tela de aniversario
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_aniversarios_exibidos` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `funcionario_id` INT(11)      NOT NULL,
  `ano`            SMALLINT     NOT NULL,
  `data_exibicao`  DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_green_aniv_func_ano` (`funcionario_id`, `ano`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notificacoes do app
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_notificacoes` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `funcionario_id` INT(11)      NOT NULL,
  `noticia_id`     INT UNSIGNED NULL,
  `titulo`         VARCHAR(160) NOT NULL,
  `mensagem`       VARCHAR(300) NULL,
  `tipo`           VARCHAR(40)  NOT NULL DEFAULT 'geral',
  `lida`           TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_green_notif_func` (`funcionario_id`, `lida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Configuracoes gerais (chave/valor)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_configuracoes` (
  `chave`      VARCHAR(80) NOT NULL,
  `valor`      TEXT        NULL,
  `updated_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Registro de tentativas de login (auditoria/limite)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_login_log` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `origem`     ENUM('app','admin') NOT NULL,
  `identificador` VARCHAR(160) NOT NULL,
  `ip`         VARCHAR(45)  NULL,
  `sucesso`    TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_green_login_id` (`identificador`),
  KEY `idx_green_login_data` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
