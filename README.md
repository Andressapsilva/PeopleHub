# PeopleHub — Sistema de Gerenciamento de Pessoas

## 1. Apresentação

O **PeopleHub** é um sistema web para cadastrar pessoas e os contatos (telefones e e-mails) de cada uma.
É um projeto acadêmico, evolução de um CRUD didático de pessoas (`nome`, `cpf`, `rg`, `nome_genitora`)
fornecido pelo professor. Foram adicionados um dashboard, temas claro e escuro, identidade visual própria e o
**módulo de contatos**, mantendo a arquitetura original em camadas.

O objetivo é **pedagógico**: mostrar, com o mínimo de ferramentas, como um frontend e um backend separados se
comunicam por HTTP/JSON e como organizar o código em camadas (Controller, Service e Repository).

O sistema roda localmente com Docker Compose. Não há hospedagem, autenticação nem dados reais.

---

## 2. Funcionalidades

- **Dashboard:** total de pessoas, total de contatos e cadastros recentes, todos lidos da API, com estados vazios
  quando não há dados.
- **Gerenciamento de pessoas:** cadastro, listagem, pesquisa por nome ou CPF, visualização de detalhes, edição e
  exclusão (com confirmação). O CPF é validado, aceita máscara e é único.
- **Gerenciamento de contatos:** vários telefones e e-mails por pessoa, com identificação (pessoal, comercial,
  profissional ou texto livre) e indicação de contato principal. Possui filtro por tipo, pesquisa por pessoa, valor
  ou identificação, detalhes, edição e exclusão.
- **Associação entre pessoas e contatos:** cada contato pertence a uma pessoa, escolhida em uma lista de pessoas
  cadastradas. Ao excluir uma pessoa, seus contatos são excluídos junto (seção 6).
- **Configurações e tema:** tema claro ou escuro, com a preferência salva no navegador.
- **Interface:** layout responsivo, sidebar recolhível no celular, foco visível, navegação por teclado, logotipo e
  favicon do PeopleHub.
- **API REST** em JSON, com validação no servidor, erros padronizados e CORS configurável.
- **Dados de demonstração** fictícios, carregados em banco novo e vazio (seção 11).

---

## 3. Tecnologias utilizadas

| Camada        | Tecnologia                                                          |
| ------------- | ------------------------------------------------------------------- |
| Backend       | PHP 8.3 (imagem `php:8.3-apache`), sem framework                    |
| Banco         | SQLite, acessado exclusivamente via **PDO** com *prepared statements* |
| Frontend      | HTML, CSS e JavaScript (módulos ES nativos), servidos por Apache (`httpd:2.4-alpine`) |
| Infraestrutura | Docker e Docker Compose                                            |
| Testes        | Suítes próprias em PHP (imagem `php:8.3-cli`) e em Node (imagem `node:22-alpine`), sem PHPUnit |
| Teste de fumaça | Script `bash` com `curl`                                          |

**Sem frameworks.** Não há Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer nem dependências npm.
O `frontend/package.json` existe só para declarar `type: module` e os scripts de teste; não há nada para instalar.

---

## 4. Estrutura do projeto

```
.
├── docker-compose.yml          # serviços da aplicação + perfis de teste
├── backend/
│   ├── Dockerfile              # php:8.3-apache + mod_rewrite
│   ├── bin/init-db.php         # cria as tabelas e aciona a carga de demonstração
│   ├── database/schema.sql     # DDL do banco
│   ├── docker/
│   │   ├── apache-vhost.conf   # DocumentRoot -> public/
│   │   ├── php.ini
│   │   └── entrypoint.sh       # inicializa o banco e sobe o Apache
│   ├── public/
│   │   ├── index.php           # front controller (único arquivo acessível)
│   │   └── .htaccess           # encaminha tudo para index.php
│   ├── tests/                  # suítes sem PHPUnit, assertivas próprias
│   │   ├── unidade.php         # runner de unidade + contrato (sem rede e sem banco em arquivo)
│   │   ├── rodar.php           # runner da suíte HTTP contra o container
│   │   ├── contrato.php        # promessas de PessoaRepository, rodadas 2×
│   │   ├── contratoContato.php # promessas de ContatoRepository (PDO e dublê)
│   │   ├── repositorioEmMemoria.php        # dublê que prova o contrato sem SQL
│   │   ├── repositorioContatoEmMemoria.php # dublê de contatos
│   │   ├── assertivas.php      # micro-runner (afirmar, afirmarIgual, capturar)
│   │   ├── http.php            # cliente HTTP mínimo (sem curl)
│   │   ├── apoioHttp.php       # pedido à API, CPF novo, pessoa descartável
│   │   ├── grupos/             # unidade: cpf, validação, resultado, rotas, serviço, erros, contatos, demonstração
│   │   └── casos/              # HTTP: crud, protocolo (CORS, 405, JSON) e contatos
│   └── src/
│       ├── autoload.php        # autoload PSR-4 sem Composer
│       ├── Bootstrap.php       # composition root (monta as dependências)
│       ├── Routes.php          # tabela de rotas da API
│       ├── Config/             # variáveis de ambiente
│       ├── Database/           # fábrica de conexão PDO e DemoSeeder (dados fictícios)
│       ├── Domain/             # Pessoa, Cpf, Contato, TipoContato, validadores + interfaces
│       ├── Repository/         # interfaces + implementações PDO (pessoas e contatos)
│       ├── Service/            # regras de negócio (CPF único, contatos etc.)
│       ├── Controller/         # tradução HTTP <-> serviço
│       ├── Http/               # Request, Response, Router, Cors, ErrorHandler, Presenters
│       └── Exception/          # erros com semântica HTTP (sem JSON)
├── frontend/
│   ├── Dockerfile              # httpd:2.4-alpine
│   ├── package.json            # só metadados + scripts de teste (sem dependências)
│   ├── tests/                  # suíte do navegador, sem npm install
│   │   ├── rodar.js            # runner
│   │   ├── assertivas.js       # micro-runner (afirmar, afirmarIgual, capturar)
│   │   └── grupos/             # cpf, validação, api, formulário, listagem, contatos
│   └── public/
│       ├── index.html
│       ├── assets/peoplehub-logo.webp # logotipo (sidebar, cabeçalho móvel e favicon)
│       ├── css/style.css       # temas e layout, com variáveis CSS
│       └── js/
│           ├── config.js       # endereço da API
│           ├── api.js          # cliente HTTP (fetch injetável)
│           ├── cpf.js          # máscara e validação de CPF
│           ├── validador.js    # validação dos campos no navegador
│           ├── contatos.js     # regras puras de contatos (validação, formatação, filtro)
│           ├── ui.js           # fachada da apresentação
│           ├── ui/
│           │   ├── formulario.js  # campos, erros e eventos
│           │   ├── tabela.js      # listagem, carregamento e ações
│           │   ├── mensagens.js   # feedback ao usuário
│           │   ├── dashboard.js   # indicadores e cadastros recentes da API
│           │   ├── navegacao.js   # páginas, menu móvel e tema persistido
│           │   ├── contatos.js    # página de contatos: tabela, filtros, formulário, detalhes
│           │   └── detalhe.js     # visualização dos dados de uma pessoa
│           └── app.js          # orquestração dos eventos
└── scripts/smoke-test.sh       # teste de fumaça do CRUD de pessoas, com curl
```

Pastas de apoio fora da árvore acima: `livro/` (material de referência do curso) e `.github/` (configuração de
ferramentas locais). Não fazem parte da execução do sistema.

Resumo dos diretórios principais:

- `backend/`: a API PHP, o schema do banco, a inicialização e as suítes de teste do servidor.
- `frontend/`: a interface estática (HTML, CSS e módulos JS) e a suíte de testes do navegador.
- `scripts/`: o teste de fumaça.

---

## 5. Arquitetura

```
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP                 │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │
│  HTML + CSS + JS (ESM)   │ ◄───────────────────────  │  Router → Controller →   │
└──────────────────────────┘        JSON / erros       │  Service → Repository    │
                                                       │  → PDO → SQLite          │
                                                       └──────────────────────────┘
```

Os dois containers são independentes: o frontend **não** executa PHP e a API **não** devolve HTML. O único
contrato entre eles é a API JSON documentada na seção 9.

O backend é organizado em camadas, cada arquivo com uma responsabilidade (SRP). Vale para pessoas e contatos:

- **Controller** (`PessoaController`, `ContatoController`): converte HTTP em chamadas de serviço e devolve a `Response`.
- **Service** (`PessoaService`, `ContatoService`): aplica as regras (validação, CPF único, pessoa existente,
  contato duplicado, contato principal). Depende de interfaces de repositório e de validador.
- **Repository** (`PessoaRepository`, `ContatoRepository`): interfaces; `PdoPessoaRepository` e
  `PdoContatoRepository` são as implementações SQLite com PDO. Trocar o banco significa criar outra implementação e
  mudar uma linha do `Bootstrap`.
- **Domain**: `Pessoa`, `Contato`, `Cpf`, `TipoContato` e os validadores, sem conhecer HTTP nem SQL.
- **Http**: `Router`, `Request`, `Response`, `Cors`, presenters (formato de saída) e `ErrorHandler`, o único lugar que
  transforma exceções em JSON de erro.
- **Bootstrap**: *composition root*, o único lugar que instancia implementações concretas.

---

## 6. Banco de dados

SQLite foi escolhido para manter o projeto simples: não há terceiro container, senha ou usuário. O arquivo fica no
volume Docker `backend-data` (`/var/lib/crud-pessoas/pessoas.sqlite` dentro do container). O acesso é feito somente
com **PDO e prepared statements**, o que protege contra SQL injection.

Tabela `pessoas`:

```sql
CREATE TABLE pessoas (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nome          TEXT NOT NULL,
    cpf           TEXT NOT NULL UNIQUE,
    rg            TEXT NOT NULL,
    nome_genitora TEXT NOT NULL,
    criado_em     TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);
```

Tabela `contatos`:

```sql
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
-- índices: (pessoa_id); UNIQUE (pessoa_id, tipo, valor); UNIQUE parcial (pessoa_id, tipo) WHERE principal = 1
```

### Relacionamento entre pessoas e contatos

Relação **1:N**: uma pessoa pode ter vários contatos e cada contato pertence a uma única pessoa
(`contatos.pessoa_id → pessoas.id`). Contatos de pessoa inexistente são impedidos pela chave estrangeira
(`PRAGMA foreign_keys = ON` em `Database/Connection.php`) e, antes disso, pelo serviço (`422`).

### Exclusão em cascata

**Decisão: `ON DELETE CASCADE`.** Um contato não faz sentido sem a pessoa, então excluir uma pessoa remove os contatos
dela, sem deixar registros órfãos. `DELETE /pessoas/{id}` continua respondendo `204`, e o frontend avisa na
confirmação que os contatos também serão excluídos.

### Inicialização e preservação dos dados

O `entrypoint.sh` executa `bin/init-db.php` a cada subida do container, e o `schema.sql` usa apenas
`CREATE ... IF NOT EXISTS`. O banco nunca é recriado: reconstruir o backend (`docker compose up -d --build`) ou
reiniciar os containers mantém os dados do volume `backend-data`. Não há sistema de migrações versionado.

---

## 7. Como executar

**Pré-requisitos:** Docker e Docker Compose. Não é preciso instalar PHP, Node nem outras ferramentas.

Na raiz do projeto:

```bash
docker compose up -d --build   # constrói as imagens e sobe os containers em segundo plano
docker compose ps              # mostra o estado; aguarde backend e frontend ficarem "healthy"
docker compose logs -f         # acompanha os logs (Ctrl+C sai; os containers continuam rodando)
```

O frontend só inicia depois que o backend estiver saudável, então a primeira subida pode levar alguns segundos.
Para ver os logs de um serviço só: `docker compose logs -f backend` ou `docker compose logs -f frontend`.

---

## 8. Acessos

| O quê                | Endereço                         |
| -------------------- | -------------------------------- |
| Frontend (interface) | <http://localhost:8080>          |
| API                  | <http://localhost:8081>          |
| Health check         | <http://localhost:8081/health>   |

O health check responde `{"status":"ok"}`.

---

## 9. API REST

Base: `http://localhost:8081`. Respostas de sucesso trazem os dados em `data`; as listagens incluem `meta.total`.

### Endpoints

| Método   | Rota                     | Descrição                        | Sucesso |
| -------- | ------------------------ | -------------------------------- | ------- |
| `GET`    | `/health`                | Verificação de saúde             | `200`   |
| `GET`    | `/pessoas`               | Lista pessoas                    | `200`   |
| `GET`    | `/pessoas/{id}`          | Busca uma pessoa                 | `200`   |
| `POST`   | `/pessoas`               | Cadastra pessoa                  | `201`   |
| `PUT`    | `/pessoas/{id}`          | Atualiza pessoa                  | `200`   |
| `DELETE` | `/pessoas/{id}`          | Remove pessoa (e seus contatos)  | `204`   |
| `GET`    | `/contatos`              | Lista todos os contatos          | `200`   |
| `GET`    | `/contatos/{id}`         | Busca um contato                 | `200`   |
| `GET`    | `/pessoas/{id}/contatos` | Lista os contatos de uma pessoa  | `200`   |
| `POST`   | `/contatos`              | Cadastra contato                 | `201`   |
| `PUT`    | `/contatos/{id}`         | Atualiza contato                 | `200`   |
| `DELETE` | `/contatos/{id}`         | Remove contato                   | `204`   |

O `POST` devolve também o cabeçalho `Location` (`/pessoas/{id}` ou `/contatos/{id}`).

### Pessoas

Corpo de entrada (POST/PUT). O CPF pode ir com ou sem máscara; a API guarda apenas os 11 dígitos:

```json
{
  "nome": "Maria da Silva",
  "cpf": "529.982.247-25",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva"
}
```

Resposta de sucesso:

```json
{
  "data": {
    "id": 1,
    "nome": "Maria da Silva",
    "cpf": "52998224725",
    "rg": "12.345.678-9",
    "nome_genitora": "Ana da Silva"
  }
}
```

```bash
curl http://localhost:8081/pessoas

curl -X POST http://localhost:8081/pessoas \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'

curl -X PUT http://localhost:8081/pessoas/1 \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria Santos","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'

curl -X DELETE http://localhost:8081/pessoas/1
```

### Contatos

`principal` é sempre booleano. A API não devolve o nome da pessoa; o frontend o obtém de `/pessoas`.

```json
{ "pessoa_id": 1, "tipo": "telefone", "valor": "(62) 99999-9999", "descricao": "Pessoal", "principal": true }
```

```json
{ "data": { "id": 1, "pessoa_id": 1, "tipo": "telefone", "valor": "62999999999", "descricao": "Pessoal", "principal": true } }
```

```bash
curl -X POST http://localhost:8081/contatos \
  -H 'Content-Type: application/json' \
  -d '{"pessoa_id":1,"tipo":"email","valor":"maria@empresa.com","descricao":"Profissional","principal":true}'

curl http://localhost:8081/contatos
curl http://localhost:8081/pessoas/1/contatos

curl -X PUT http://localhost:8081/contatos/1 \
  -H 'Content-Type: application/json' \
  -d '{"pessoa_id":1,"tipo":"email","valor":"maria@empresa.com","descricao":"Trabalho","principal":false}'

curl -X DELETE http://localhost:8081/contatos/1
```

Os exemplos usam o id `1`; ajuste para um id existente (consulte `GET /pessoas`).

---

## 10. Validações e respostas HTTP

### Pessoas

| Campo           | Regra                                                                 |
| --------------- | --------------------------------------------------------------------- |
| `nome`          | Obrigatório, 3–120 caracteres, letras/espaços/apóstrofo/ponto/hífen   |
| `cpf`           | Obrigatório, 11 dígitos, dígitos verificadores válidos e **único**    |
| `rg`            | Obrigatório, 4–20 caracteres (letras, números, `.`, `/`, `-`, espaço) |
| `nome_genitora` | Mesmas regras do `nome`                                               |

### Contatos (`Domain/ContatoValidator.php`, espelhadas em `js/contatos.js`)

| Campo       | Regra                                                                                              |
| ----------- | -------------------------------------------------------------------------------------------------- |
| `pessoa_id` | Obrigatório, inteiro ≥ 1 e **pessoa existente** (senão `422` em `pessoa_id`)                       |
| `tipo`      | Obrigatório: `telefone` ou `email`                                                                 |
| `valor`     | Obrigatório. Telefone: 10 ou 11 dígitos com DDD (celular começa com 9), guardado só com dígitos. E-mail: formato válido, até 254 caracteres, guardado em minúsculas |
| `descricao` | Opcional (identificação: pessoal, comercial, profissional ou texto livre), até 60 caracteres       |
| `principal` | Opcional (padrão `false`); se enviado, precisa ser booleano de verdade (`"true"` e `1` são recusados) |

Regras de negócio: a mesma pessoa não repete o mesmo `tipo` + `valor` (`422` em `valor`), e só pode haver **um contato
principal por pessoa e por tipo**: ao marcar um novo principal, o anterior é desmarcado automaticamente.

A validação existe **nos dois lados**, de propósito: no navegador (`js/validador.js`, `js/contatos.js`) para dar
retorno rápido, e na API, que é a **fonte da verdade**. Qualquer pessoa pode chamar a API diretamente.

### Corpo da requisição

- O corpo de `POST`/`PUT` precisa ser **JSON** com raiz **objeto**. JSON malformado, lista, string, número ou `null`
  são recusados com `400` (`invalid_json` ou `invalid_json_structure`).
- O `Content-Type` precisa ser `application/json`, com ou sem parâmetros válidos como `charset=utf-8` (maiúsculas e
  minúsculas não importam). Qualquer outro tipo recebe `415`, mesmo que contenha o texto `application/json` em algum
  trecho.

### Resposta de erro

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "cpf": "O CPF informado é inválido."
    }
  }
}
```

Os códigos são `validation_error`, `not_found`, `route_not_found`, `method_not_allowed`, `invalid_json`,
`invalid_json_structure`, `unsupported_media_type`, `cpf_conflict`, `integrity_conflict` e `internal_error`.

| Status | Quando acontece                                                                  |
| ------ | -------------------------------------------------------------------------------- |
| `400`  | JSON malformado ou raiz JSON que não seja um objeto                              |
| `404`  | Rota, pessoa ou contato inexistente (também em `/pessoas/{id}/contatos`)         |
| `405`  | Método não permitido na rota (responde `Allow`)                                  |
| `409`  | Violação de integridade no banco (CPF recusado pela restrição `UNIQUE`, em corrida) |
| `415`  | Tipo de mídia não é `application/json`                                           |
| `422`  | Validação de campos (inclusive CPF duplicado, pessoa inexistente e contato duplicado) |
| `500`  | Erro inesperado (detalhes apenas no log do container)                           |

No `PUT` de contatos, o `404` vem antes da validação.

### CORS

Como o frontend (`:8080`) e a API (`:8081`) são origens diferentes, a API responde com
`Access-Control-Allow-Origin` apenas para as origens de `CORS_ALLOWED_ORIGINS` (padrão: `http://localhost:8080` e
`http://127.0.0.1:8080`), `Vary: Origin` em todas as respostas e `204` para o *preflight* `OPTIONS`.
Para permitir outra origem, altere a variável no `docker-compose.yml` e recrie o backend:

```yaml
environment:
  CORS_ALLOWED_ORIGINS: "http://localhost:8080,http://localhost:3000"
```

O CORS é uma regra **do navegador**; `curl` e Postman ignoram esse bloqueio.

---

## 11. Dados de demonstração

O sistema inicia com dados **fictícios** quando o banco é **novo e vazio**: `bin/init-db.php` chama
`Database/DemoSeeder.php`, que insere **4 pessoas** e **9 contatos** (telefones e e-mails, com identificações pessoal,
comercial e profissional, principais e secundários).

| Pessoa                    | Contatos                                                                            |
| ------------------------- | ----------------------------------------------------------------------------------- |
| Helena Marques Duarte     | telefone pessoal (principal) · e-mail pessoal (principal)                           |
| Rafael Lima Antunes       | telefone comercial (principal) · telefone pessoal · e-mail profissional (principal) |
| Beatriz Carvalho Nogueira | e-mail pessoal (principal)                                                          |
| Tiago Moreira Bastos      | telefone pessoal (principal) · e-mail profissional (principal) · e-mail pessoal     |

Tudo é inventado: nomes fictícios, CPFs válidos apenas matematicamente (dígitos verificadores corretos, sem pertencer
a ninguém conhecido), RGs e telefones inventados e e-mails em domínios reservados para exemplos (`example.com`,
`example.org`, `example.net`). A lista completa está em `DemoSeeder::PESSOAS`.

Como a carga é protegida:

- O SQLite guarda um marcador no próprio arquivo (`PRAGMA user_version`), que é `0` até a primeira avaliação.
- Se o banco não tem nenhuma pessoa nem contato, os dados entram em **uma única transação** (tudo ou nada) e o
  marcador vira `1`.
- Se o banco **já tem registros**, nada é inserido, alterado ou apagado; apenas o marcador vira `1`. **Bancos já
  preenchidos não recebem a carga.**
- Com o marcador em `1`, reiniciar os containers ou reconstruir as imagens **não duplica** nem repõe nada. Se você
  excluir registros pela interface, **eles não são reinseridos automaticamente**.
- O banco nunca é recriado e o volume `backend-data` não é tocado.

Os dados de demonstração podem ser editados ou excluídos normalmente.

> Um ambiente que já tinha dados antes da carga existir (como o banco de desenvolvimento, que tem apenas uma pessoa
> cadastrada manualmente e nenhum contato) **não** exibe os dados de demonstração. Eles aparecem numa instalação
> nova, com banco vazio.

Para voltar à demonstração é preciso começar com um banco novo, o que **apaga todos os dados** do volume
(`docker compose down -v`). Faça isso somente em uma instalação de teste, sem dados a preservar.

---

## 12. Testes

### Suítes pelo Docker (nada a instalar)

```bash
docker compose --profile testes run --rm unidade           # unidade + contrato, sem rede e sem banco em arquivo
docker compose --profile testes run --rm testes            # suíte HTTP, contra o backend no ar
docker compose --profile testes run --rm frontend-testes   # suíte do frontend, em Node
```

A suíte HTTP (`testes`) sobe o backend automaticamente; as demais não precisam da aplicação rodando.

Resultados da última execução completa:

| Suíte    | Resultado                                |
| -------- | ---------------------------------------- |
| Unidade  | 14 grupos, 261 casos, 0 falhas           |
| HTTP     | 22 testes, 143 casos, 0 falhas           |
| Frontend | 6 grupos, 91 casos, 0 falhas             |

Os números acima refletem a última execução registrada; se o código mudar, rode as suítes novamente.

Alternativa, se houver `php` e `node` na máquina:

```bash
php backend/tests/unidade.php                      # unidade + contrato
APP_URL=http://localhost:8081 php backend/tests/rodar.php
cd frontend && node tests/rodar.js                 # ou: npm test
```

### Grupos da suíte de unidade

| Grupo | Casos | O que prova |
| ----- | ----: | ----------- |
| `cpf` | 11 | máscara, dígitos verificadores, sequências repetidas, entradas inválidas |
| `validação` | 18 | aceita e normaliza; uma mensagem por campo, com o texto exato |
| `resultado` | 5 | `ValidationResult` é imutável e preserva o primeiro erro do campo |
| `rotas` | 7 | `{id:int}` só casa com número, tipo desconhecido falha cedo, fábrica adia o controller |
| `serviço` | 19 | CPF único, 404 antes de validar, atualizar sem trocar o próprio CPF |
| `erros` | 15 | 422/405/404/400/409/500, `fields`, `Allow`, `UNIQUE` de CPF e 23000 que não é CPF |
| `contrato` | 17 × 2 | as **mesmas** promessas passam no `PdoPessoaRepository` e no dublê em memória |
| `contatos: validação` | 27 | tipo, valor (telefone/e-mail), descrição, `principal` booleano estrito |
| `contatos: serviço` | 20 | pessoa existente, duplicidade, contato principal único, 404 |
| `contatos: integridade` | 11 | chave estrangeira, `ON DELETE CASCADE`, índices únicos |
| `contrato contatos` | 21 × 2 | mesmas promessas no repositório PDO e no dublê em memória |
| `demonstração` | 46 | carga fictícia: 4 pessoas, 9 contatos, idempotência e preservação de dados existentes |

O contrato é o motivo de existir o dublê: as duas implementações passam pelos mesmos casos, o que transforma
"respeita a interface" em algo verificado, e não apenas afirmado.

### Suíte HTTP

Cobre 22 testes (pessoas e contatos): health, listagem, criação (201 + `Location`), 422 por campo, CPF repetido,
busca, atualização, exclusão (204 e 404 depois), rota inexistente, 405 com `Allow`, JSON quebrado, JSON com raiz que
não é objeto (400), objeto sem campos (422), `Content-Type` incompatível (415), `Content-Type` com caixa diferente ou
`charset` válido, id não numérico (404 da rota, sem tocar no banco), CORS (preflight, origem permitida e origem
estranha), `nosniff` e o CRUD de contatos. Cada teste cria os próprios dados com CPFs válidos e inéditos e os apaga no
fim, então a suíte pode rodar em um banco com dados.

### Suíte do frontend

Importa os módulos ES reais (`cpf.js`, `validador.js`, `api.js`, `contatos.js`, `ui/formulario.js` e `ui/tabela.js`)
no Node, sem DOM e sem rede: `fetch` é injetado, a máscara recebe um objeto com `value`/`selectionStart` e a busca
usa dados de teste. Cobre CPF, validação campo a campo, o cliente HTTP (erro da API, 2xx sem JSON, 204, queda de
rede), a máscara preservando o cursor, a busca por nome/CPF e as regras de contatos. A orquestração de `app.js`, o
DOM, os temas e a navegação responsiva são verificados manualmente no navegador (checklist abaixo).

### Teste de fumaça

Com os containers no ar:

```bash
./scripts/smoke-test.sh
```

Requer `bash` e `curl` (Linux, macOS, Git Bash ou WSL com distribuição instalada). O script cobre apenas o CRUD de
**pessoas** (os contatos são cobertos pela suíte HTTP): health check, frontend, preflight CORS, cadastro, CPF
duplicado, CPF inválido, listagem, busca, atualização, `404` ao atualizar/excluir id inexistente, `405` com `Allow`,
exclusão, `404` após exclusão e rota inexistente. Ele cria uma pessoa própria e a apaga no fim, sem tocar nos demais
registros.

No Windows sem `bash`, foi possível executá-lo por um container temporário, que não altera volumes:

```powershell
docker run --rm -v "${PWD}\scripts:/s:ro" -e API_URL=http://host.docker.internal:8081 -e FRONTEND_URL=http://host.docker.internal:8080 alpine sh -c "apk add --no-cache bash curl >/dev/null && bash /s/smoke-test.sh"
```

Na última execução, todas as verificações passaram.

### Checklist manual

1. cadastrar uma pessoa válida → aparece na tabela;
2. tentar CPF repetido → mensagem no campo CPF;
3. editar → formulário entra em modo edição e salva com `PUT`;
4. excluir → confirmação e remoção da tabela;
5. recarregar a página → dados continuam lá (persistidos no volume);
6. clicar duas vezes em "Cadastrar" → botão desabilita e só um `POST` sai na aba Network;
7. corrigir um dígito no meio do CPF → o cursor fica onde estava, não pula para o fim;
8. alternar o tema e recarregar → a preferência continua aplicada;
9. pesquisar por nome e CPF, incluindo uma busca sem resultados;
10. visualizar os detalhes de uma pessoa pela ação "Ver";
11. abrir a navegação e o formulário em telas estreitas → sem rolagem horizontal da página;
12. em **Contatos**, cadastrar telefone e e-mail para uma pessoa → aparecem na tabela com o nome da pessoa;
13. marcar um segundo contato principal do mesmo tipo → o anterior deixa de ser principal;
14. repetir o mesmo valor para a mesma pessoa → erro no campo Valor;
15. filtrar por tipo e pesquisar por pessoa/valor/identificação; ver, editar e excluir um contato;
16. excluir uma pessoa → a confirmação avisa dos contatos e eles somem junto; o Dashboard mostra os totais atualizados;
17. em um banco novo (somente em instalação de teste), o Dashboard mostra 4 pessoas e 9 contatos.

Se o navegador mostrar a versão antiga depois de um rebuild do frontend, force a atualização (`Ctrl+F5`): os módulos
JavaScript podem ficar em cache.

---

## 13. Encerramento

Para parar os containers **mantendo os dados**:

```bash
docker compose down
```

O volume `backend-data`, onde está o banco, é preservado. Na próxima subida (`docker compose up -d --build`) os dados
continuam lá.

> **Não use `docker compose down -v` no encerramento normal.** A opção `-v` remove o volume e **apaga o banco**.
> Use-a apenas se quiser, de propósito, começar do zero.

---

## 14. Decisões didáticas

- **Autoload próprio** em vez de Composer: mostra o que o `spl_autoload_register` faz.
- **`public/index.php` como único ponto de entrada**: `src/` e `database/` não são acessíveis pela web
  (teste: `http://localhost:8081/src/Domain/Pessoa.php` devolve `404`).
- **ES Modules nativos** (`<script type="module">`): separação de arquivos sem bundler.
- **`textContent` em vez de `innerHTML`** ao montar a tabela: evita XSS.
- **Camadas explícitas** (Controller → Service → Repository): cada uma pode ser lida isoladamente.
- **Erros padronizados em JSON** com erros por campo, permitindo que o frontend destaque o input certo.
- **Sem container de injeção**: o `Bootstrap` monta o grafo de dependências à mão, o que é mais fácil de ler do que
  uma biblioteca de DI em um projeto deste tamanho.
- **Rota com tipo** (`/pessoas/{id:int}`): `GET /pessoas/abc` responde `404` no roteador, sem abrir conexão nem
  consultar o banco. Tipo desconhecido (`{id:uuid}`) falha na inicialização, não em produção.
- **`Content-Type` validado por expressão regular estrita** em `Request::exigirJson()`, conforme a seção 10.
- **CPF duplicado convive com os outros erros**: se o `cpf` é válido mas já existe, o `422` traz `fields.cpf` junto
  com os demais campos inválidos, e o usuário corrige tudo de uma vez.
- **`23000` interpretado com cuidado**: o `ErrorHandler` só culpa o CPF quando a mensagem do driver cita `cpf` **e**
  `unique`/`duplicate`; qualquer outra violação de integridade vira `409 integrity_conflict`.
- **Exceções de domínio sem HTTP**: `NotFoundException` e `ValidationException` estendem `RuntimeException`; só
  `HttpException` carrega status. O `ErrorHandler` é o único tradutor.
- **PDO preguiçoso**: o `Bootstrap` passa uma fábrica de controller para o `Router`, então `/health` e rotas
  inexistentes respondem sem tocar no banco.
- **No navegador**: trava de envio (clique duplo dispara um `POST` só), `2xx` sem JSON vira `ApiError` em vez de
  `null`, e a máscara de CPF preserva o cursor ao editar no meio do número.

### Aderência ao SOLID

| Princípio | Onde aparece |
| --------- | ------------ |
| **SRP**   | `Controller` (HTTP ↔ serviço), `Service` (regras), `Repository` (SQL), `Http/ErrorHandler` (exceções → JSON), presenters (entidade → contrato), `Routes` (tabela de rotas); no frontend, `ui/formulario.js`, `ui/tabela.js` e `ui/mensagens.js` |
| **OCP**   | `Router::map()` aceita qualquer verbo; a hierarquia de `Exception` é extensível; os repositórios aceitam novas implementações |
| **LSP**   | `PessoaRepository` tem duas implementações, `PdoPessoaRepository` e o dublê `PessoaRepositoryEmMemoria`, que passam no mesmo `tests/contrato.php`; o mesmo vale para contatos |
| **ISP**   | `PessoaValidatorInterface` expõe só `validar()`; os repositórios expõem só as operações usadas pelos serviços |
| **DIP**   | `Service` depende de interfaces de validador e repositório; `Cors` apenas **devolve** cabeçalhos (quem escreve é o `ResponseEmitter`); no frontend, `criarPessoasApi({ baseUrl, fetchImpl })` permite injetar o `fetch` |

Uma divergência conhecida em relação ao livro do curso: o `ErrorHandler` monta o payload por `instanceof`, então um
**novo** formato de erro exige editar o handler. O comportamento atual está fixado em
`backend/tests/grupos/erros.php`.

---

## 15. Limitações

- Projeto **didático**: não há autenticação, autorização, HTTPS, rate limit nem paginação.
- O esquema é criado por `schema.sql` idempotente; não há sistema de migrações versionado.
- Telefones são guardados só com dígitos, sem DDI.
- CPF/RG são dados pessoais; use apenas dados fictícios (LGPD).
- `display_errors` está desligado no container; detalhes vão para `docker compose logs backend`.
- Não use em produção sem adicionar autenticação, HTTPS, backups e *hardening* do Apache/PHP.

---

## 16. Solução de problemas

| Sintoma                                 | Causa provável / solução                                                         |
| --------------------------------------- | -------------------------------------------------------------------------------- |
| `Não foi possível conectar ao servidor` | backend parado ou porta 8081 ocupada (`docker compose ps`)                       |
| Erro de CORS no console                 | origem fora de `CORS_ALLOWED_ORIGINS`                                            |
| Porta 8080/8081 em uso                  | altere o mapeamento no `docker-compose.yml` e `js/config.js`                     |
| Alterações não aparecem                 | rebuild: `docker compose up -d --build` e `Ctrl+F5` no navegador                 |
| Quero começar com banco vazio           | `docker compose down -v` e depois `docker compose up -d --build` (**apaga os dados**) |
