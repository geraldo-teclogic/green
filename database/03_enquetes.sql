-- =====================================================================
-- GREEN CONECTA - Enquetes (modulo adicional)
-- Banco alvo : gestorli_green
-- SGBD       : MySQL / MariaDB
-- Engine     : InnoDB / utf8mb4
-- =====================================================================
-- Enquetes criadas no painel gestor e votadas no aplicativo mobile.
-- O periodo (data_inicio/data_fim) define quando a enquete fica
-- visivel e apta a votacao; apos data_fim o voto e bloqueado.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Enquetes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_enquetes` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo`             VARCHAR(200) NOT NULL COMMENT 'Pergunta/titulo da enquete',
  `descricao`          VARCHAR(500) NULL,
  `tipo`               ENUM('unica','multipla') NOT NULL DEFAULT 'unica' COMMENT 'Escolha unica ou multipla',
  `status`             ENUM('agendada','ativa','encerrada') NOT NULL DEFAULT 'agendada',
  `data_inicio`        DATETIME     NOT NULL COMMENT 'Inicio da postagem/votacao',
  `data_fim`           DATETIME     NOT NULL COMMENT 'Encerramento automatico da votacao',
  `mostrar_resultados` TINYINT(1)   NOT NULL DEFAULT 1 COMMENT 'Exibir parciais apos o voto',
  `autor_id`           INT UNSIGNED NULL COMMENT 'green_admins.id',
  `created_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_green_enq_status` (`status`),
  KEY `idx_green_enq_periodo` (`data_inicio`, `data_fim`),
  KEY `idx_green_enq_autor` (`autor_id`),
  CONSTRAINT `fk_green_enq_autor` FOREIGN KEY (`autor_id`)
    REFERENCES `green_admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Opcoes de resposta
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_enquetes_opcoes` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enquete_id` INT UNSIGNED NOT NULL,
  `texto`      VARCHAR(255) NOT NULL,
  `ordem`      INT          NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_green_enqop_enquete` (`enquete_id`),
  CONSTRAINT `fk_green_enqop_enquete` FOREIGN KEY (`enquete_id`)
    REFERENCES `green_enquetes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Votos
-- Um registro por opcao escolhida. A chave unica impede que o mesmo
-- funcionario vote duas vezes na mesma opcao (voto duplicado).
-- A regra de "um voto por enquete" tambem e validada pela API.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `green_enquetes_votos` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enquete_id`     INT UNSIGNED NOT NULL,
  `opcao_id`       INT UNSIGNED NOT NULL,
  `funcionario_id` INT(11)      NOT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_green_voto_unico` (`enquete_id`, `opcao_id`, `funcionario_id`),
  KEY `idx_green_voto_enquete` (`enquete_id`),
  KEY `idx_green_voto_opcao` (`opcao_id`),
  KEY `idx_green_voto_func` (`funcionario_id`),
  CONSTRAINT `fk_green_voto_enquete` FOREIGN KEY (`enquete_id`)
    REFERENCES `green_enquetes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_green_voto_opcao` FOREIGN KEY (`opcao_id`)
    REFERENCES `green_enquetes_opcoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
