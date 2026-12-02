-- =====================================================================
-- GREEN CONECTA - Dados iniciais (seed)
-- Banco alvo: gestorli_green
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Categorias padrao
-- ---------------------------------------------------------------------
INSERT INTO `green_categorias` (`nome`, `slug`, `descricao`, `icone`, `cor`, `ordem`, `status`) VALUES
  ('Noticias',              'noticias',        'Novidades e informacoes gerais da empresa',   'newspaper-outline',        '#5d7e62', 1, 1),
  ('Comunicados',           'comunicados',     'Comunicados oficiais da direcao',             'megaphone-outline',        '#50595c', 2, 1),
  ('Aniversariantes',       'aniversariantes', 'Felicitacoes aos aniversariantes',            'gift-outline',             '#fa3e3e', 3, 1),
  ('Eventos',               'eventos',         'Eventos, treinamentos e confraternizacoes',   'calendar-outline',         '#b3c67f', 4, 1),
  ('Campanhas',             'campanhas',       'Campanhas internas e acoes especiais',        'ribbon-outline',           '#5d7e62', 5, 1),
  ('Recursos Humanos',      'recursos-humanos','Informacoes de RH, beneficios e pessoas',     'people-outline',           '#50595c', 6, 1),
  ('Seguranca do Trabalho', 'seguranca',       'SIPAT, EPI e orientacoes de seguranca',       'shield-checkmark-outline', '#fa3e3e', 7, 1),
  ('Meio Ambiente',         'meio-ambiente',   'Sustentabilidade e acoes ambientais',         'leaf-outline',             '#b3c67f', 8, 1),
  ('Institucional',         'institucional',   'Cultura, missao, visao e valores da Green',   'business-outline',         '#5d7e62', 9, 1)
ON DUPLICATE KEY UPDATE `nome` = VALUES(`nome`);

-- ---------------------------------------------------------------------
-- Administrador padrao
-- Login : admin@greenconecta.com.br
-- Senha : Green@2026   (ALTERAR APOS O PRIMEIRO ACESSO)
-- ---------------------------------------------------------------------
INSERT INTO `green_admins` (`nome`, `email`, `senha_hash`, `nivel`, `setor`, `ativo`)
VALUES (
  'Administrador Green',
  'admin@greenconecta.com.br',
  '$2y$10$dScfXslGI3wzuMtneLZH6uqmE30i6Mwglsx8sNsQOJmTDqBC70jbu',
  'administrador',
  'Comunicacao',
  1
)
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

-- ---------------------------------------------------------------------
-- Configuracoes iniciais
-- ---------------------------------------------------------------------
INSERT INTO `green_configuracoes` (`chave`, `valor`) VALUES
  ('app_nome',                 'Green Conecta'),
  ('cor_primaria',             '#5d7e62'),
  ('cor_secundaria',           '#b3c67f'),
  ('cor_fundo',                '#f8f8d6'),
  ('cor_texto',                '#50595c'),
  ('cor_alerta',               '#fa3e3e'),
  ('itens_por_pagina',         '10'),
  ('permitir_cadastro',        '0'),
  ('mensagem_boas_vindas',     'Bem-vindo(a) a rede interna da Green!'),
  ('token_validade_horas',     '720')
ON DUPLICATE KEY UPDATE `valor` = VALUES(`valor`);

-- ---------------------------------------------------------------------
-- Publicacao de exemplo (opcional - pode ser removida)
-- ---------------------------------------------------------------------
INSERT INTO `green_noticias`
  (`titulo`, `resumo`, `conteudo`, `categoria_id`, `autor_id`, `setor`, `status`, `destaque`, `permitir_like`, `permitir_comentarios`, `data_publicacao`)
SELECT
  'Bem-vindo ao Green Conecta!',
  'Nossa nova rede interna de comunicacao esta no ar.',
  '<p>Este e o canal oficial de comunicacao interna da Green. Aqui voce acompanha noticias, comunicados, eventos, campanhas e muito mais.</p><p>Curta, comente e participe!</p>',
  (SELECT id FROM `green_categorias` WHERE `slug` = 'institucional' LIMIT 1),
  (SELECT id FROM `green_admins` WHERE `email` = 'admin@greenconecta.com.br' LIMIT 1),
  'Comunicacao',
  'publicado',
  1, 1, 1,
  NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `green_noticias` WHERE `titulo` = 'Bem-vindo ao Green Conecta!');
