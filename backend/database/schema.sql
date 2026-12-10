-- Esquema do banco de dados (SQLite).
-- Executado por bin/init-db.php na subida do container; é idempotente.

CREATE TABLE IF NOT EXISTS pessoas (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nome           TEXT NOT NULL,
    cpf            TEXT NOT NULL UNIQUE,
    rg             TEXT NOT NULL,
    nome_genitora  TEXT NOT NULL,
    criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_pessoas_nome ON pessoas (nome);

-- Contatos (telefone ou e-mail) de uma pessoa. Só usa CREATE ... IF NOT EXISTS,
-- então roda sem risco sobre um banco já existente: nenhuma linha de pessoas é alterada.
-- ON DELETE CASCADE: remover uma pessoa remove os contatos dela (sem contatos órfãos).
-- A coluna pessoa_id exige PRAGMA foreign_keys = ON, ligado em Database\Connection.
CREATE TABLE IF NOT EXISTS contatos (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    pessoa_id      INTEGER NOT NULL REFERENCES pessoas (id) ON DELETE CASCADE,
    tipo           TEXT NOT NULL CHECK (tipo IN ('telefone', 'email')),
    valor          TEXT NOT NULL CHECK (length(trim(valor)) > 0),
    descricao      TEXT NOT NULL DEFAULT '',
    principal      INTEGER NOT NULL DEFAULT 0 CHECK (principal IN (0, 1)),
    criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_contatos_pessoa ON contatos (pessoa_id);

-- Uma pessoa não repete o mesmo contato.
CREATE UNIQUE INDEX IF NOT EXISTS ux_contatos_pessoa_tipo_valor ON contatos (pessoa_id, tipo, valor);

-- No máximo um contato principal por pessoa e tipo.
CREATE UNIQUE INDEX IF NOT EXISTS ux_contatos_principal ON contatos (pessoa_id, tipo) WHERE principal = 1;
