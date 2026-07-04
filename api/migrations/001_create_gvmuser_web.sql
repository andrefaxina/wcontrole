-- =============================================================================
-- 001_create_gvmuser_web.sql
-- -----------------------------------------------------------------------------
-- Tabela DEDICADA do módulo web. NÃO altera a tabela legada `gvmuser` (mantida e
-- escrita pelo desktop VDF). Aqui ficam:
--   * allowlist de acesso web (`ativo`) — padrão NEGA: quem não tem linha aqui
--     com ativo='S' não entra no módulo web, mesmo sendo usuário do desktop;
--   * senha web em hash forte (`senha_hash`, bcrypt) — definida na ATIVAÇÃO do
--     1º acesso (valida a senha atual do desktop e grava o bcrypt). A partir daí
--     o web NÃO depende mais do esquema reversível +87 do desktop;
--   * proteção anti-brute-force (`tentativas`, `bloqueado_ate`).
--
-- Redefinir senha web (ex.: usuário trocou a senha no desktop): zere o hash, e o
-- próximo login re-valida no desktop e re-grava o bcrypt:
--   UPDATE gvmuser_web SET senha_hash = NULL WHERE gvmuser_recnum = <recnum>;
--
-- Liberar/!bloquear acesso de um usuário:
--   INSERT INTO gvmuser_web (gvmuser_recnum, ativo) VALUES (<recnum>, 'S')
--     ON DUPLICATE KEY UPDATE ativo='S';
--   UPDATE gvmuser_web SET ativo='N' WHERE gvmuser_recnum = <recnum>;  -- revoga
-- =============================================================================

CREATE TABLE IF NOT EXISTS gvmuser_web (
    gvmuser_recnum  BIGINT       NOT NULL COMMENT 'FK lógica -> gvmuser.RECNUM (sem constraint: gvmuser é tabela legada VDF)',
    ativo           CHAR(1)      NOT NULL DEFAULT 'S' COMMENT 'S = liberado p/ módulo web; qualquer outro = negado',
    senha_hash      VARCHAR(255)     NULL COMMENT 'bcrypt da senha web; NULL = ainda não ativado (1º acesso valida no legado)',
    tentativas      INT          NOT NULL DEFAULT 0 COMMENT 'falhas consecutivas de senha (zera no sucesso)',
    bloqueado_ate   DATETIME         NULL COMMENT 'se no futuro, login bloqueado por excesso de tentativas',
    ultimo_login    DATETIME         NULL,
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (gvmuser_recnum)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Carga inicial: liberar apenas usuários de nível GVM (admin). senha_hash NULL ->
-- ativam no 1º acesso com a própria senha do desktop. Idempotente.
INSERT INTO gvmuser_web (gvmuser_recnum, ativo, senha_hash)
SELECT u.RECNUM, 'S', NULL
  FROM gvmuser u
 WHERE u.NIVEL = 'GVM'
   AND NOT EXISTS (SELECT 1 FROM gvmuser_web w WHERE w.gvmuser_recnum = u.RECNUM);

-- =============================================================================
-- RECOMENDADO (executar como root, manualmente): usuário de banco com PRIVILÉGIO
-- MÍNIMO para a aplicação web, em vez de `root`. Limita o estrago de um eventual
-- SQLi/RCE no módulo exposto. Ajuste o host de origem conforme o deploy.
-- O app só precisa de leitura no legado e de R/W na tabela web (+ tabelas que os
-- próximos módulos usarem). Exemplo mínimo para a autenticação:
--
--   CREATE USER IF NOT EXISTS 'wprod_web'@'%' IDENTIFIED BY '<senha-forte-unica>';
--   GRANT SELECT ON baby.gvmuser  TO 'wprod_web'@'%';
--   GRANT SELECT ON baby.ftempres TO 'wprod_web'@'%';
--   GRANT SELECT, INSERT, UPDATE ON baby.gvmuser_web TO 'wprod_web'@'%';
--   FLUSH PRIVILEGES;
--
-- Depois troque DB_USERNAME/DB_PASSWORD no .env e recrie o container da API.
-- =============================================================================
