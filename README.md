# PeopleHub

## Apresentação

O **PeopleHub** é uma aplicação web para cadastrar e consultar pessoas e administrar os telefones e e-mails associados a cada cadastro. A interface se comunica com uma API HTTP em JSON, e os dados ficam armazenados localmente em SQLite.

Este é um projeto acadêmico de Engenharia de Software. Ele começou como um CRUD didático de pessoas e foi ampliado durante o desenvolvimento para incluir contatos, uma interface própria e uma organização mais clara entre as partes do sistema.

## Sobre o desenvolvimento

A estrutura inicial, fornecida no contexto da disciplina, permitia operações básicas sobre pessoas. A partir dela, foram desenvolvidos novos recursos e reorganizados o backend e o frontend, com atenção à separação de responsabilidades, à manutenção do código e à validação dos dados.

As escolhas do projeto também refletem o objetivo de praticar conceitos estudados: comunicação entre cliente e servidor, organização em camadas e testes de diferentes partes da aplicação. O sistema foi pensado para execução local; não possui hospedagem nem autenticação.

## Funcionalidades

- Cadastrar, listar, pesquisar, consultar, editar e excluir pessoas. A pesquisa considera nome e CPF; o CPF é validado e deve ser único.
- Cadastrar e administrar vários telefones e e-mails para cada pessoa, com descrição e indicação de contato principal.
- Pesquisar e filtrar contatos por tipo, pessoa, valor ou descrição.
- Consultar no dashboard o total de pessoas, o total de contatos e os cadastros recentes.
- Alternar entre tema claro e escuro, com preferência salva no navegador.
- Manter a interface responsiva, incluindo navegação adaptada a telas menores.

Ao excluir uma pessoa, seus contatos também são removidos.

## Demonstração do sistema

### Dashboard

Visão geral dos cadastros, indicadores e atividades recentes.

![Dashboard do PeopleHub](frontend/public/assets/screenshots/dashboard.png)

### Gerenciamento de pessoas

Listagem, pesquisa e ações disponíveis para os registros.

![Gerenciamento de pessoas no PeopleHub](frontend/public/assets/screenshots/pessoas.png)

### Gerenciamento de contatos

Telefones e e-mails vinculados às pessoas cadastradas.

![Gerenciamento de contatos no PeopleHub](frontend/public/assets/screenshots/contatos.png)

## Tecnologias utilizadas

- **Backend:** PHP 8.3, sem framework.
- **Frontend:** HTML, CSS e JavaScript com módulos ES nativos.
- **Banco de dados:** SQLite, acessado por PDO e *prepared statements*.
- **Execução:** Docker e Docker Compose; Apache nos containers da aplicação.
- **Testes:** PHP, Node.js e um script de fumaça em Bash com `curl`.

Não há dependências de Composer ou npm para instalar. O `frontend/package.json` declara o tipo de módulo e os scripts de teste.

## Interface

O repositório inclui o logotipo em `frontend/public/assets/peoplehub-logo.webp`.

## Organização do projeto

```text
.
├── backend/
│   ├── bin/          # inicialização do banco
│   ├── database/     # schema SQLite
│   ├── docker/       # configuração do Apache, PHP e entrypoint
│   ├── public/       # ponto de entrada HTTP da API
│   ├── src/          # configuração, domínio, HTTP e camadas da aplicação
│   └── tests/        # testes de unidade, contrato e HTTP
├── frontend/
│   ├── public/       # HTML, CSS, JavaScript e imagens
│   └── tests/        # testes dos módulos do frontend
├── scripts/          # teste de fumaça
└── docker-compose.yml
```

No backend, `Controller`, `Service` e `Repository` separam a comunicação HTTP, as regras de negócio e o acesso a dados. `Domain` contém as entidades e validações do domínio; `Http` reúne o roteamento e o tratamento de requisições e respostas. No frontend, os módulos em `public/js` organizam o acesso à API, as regras de formulário e a interface.

## Como executar

É necessário ter Docker e Docker Compose instalados. Não é preciso instalar PHP ou Node.js na máquina.

Na raiz do repositório, execute:

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f
```

Aguarde os serviços aparecerem como `healthy`. A primeira inicialização pode levar alguns segundos: o frontend aguarda a verificação de saúde do backend.

- Interface: <http://localhost:8080>
- API: <http://localhost:8081>
- Verificação da API: <http://localhost:8081/health>

O SQLite é armazenado no volume Docker `backend-data` (em `/var/lib/crud-pessoas/pessoas.sqlite` dentro do container). Reiniciar ou reconstruir os containers preserva os dados. Para parar os serviços sem apagar o banco:

```bash
docker compose down
```

O banco recebe **dados fictícios de demonstração** (4 pessoas e 9 contatos) somente na primeira inicialização em que ainda não há registros. Um banco que já tinha dados não recebe essa carga, e os registros apagados depois não são inseridos novamente. Evite `docker compose down -v`: essa opção remove o volume e apaga o banco.

## API

A API usa JSON e tem base em `http://localhost:8081`. Em geral, respostas de sucesso incluem os dados em `data`; listagens também incluem `meta.total`. O `POST` retorna `201` e o cabeçalho `Location`; as exclusões retornam `204`.

| Método | Rota | Finalidade |
| --- | --- | --- |
| `GET` | `/health` | Verificar se a API está disponível |
| `GET` | `/pessoas` | Listar pessoas |
| `GET` | `/pessoas/{id}` | Consultar uma pessoa |
| `POST` | `/pessoas` | Cadastrar pessoa |
| `PUT` | `/pessoas/{id}` | Atualizar pessoa |
| `DELETE` | `/pessoas/{id}` | Excluir pessoa e seus contatos |
| `GET` | `/contatos` | Listar contatos |
| `GET` | `/contatos/{id}` | Consultar contato |
| `GET` | `/pessoas/{id}/contatos` | Listar contatos de uma pessoa |
| `POST` | `/contatos` | Cadastrar contato |
| `PUT` | `/contatos/{id}` | Atualizar contato |
| `DELETE` | `/contatos/{id}` | Excluir contato |

Para cadastrar uma pessoa, envie `nome`, `cpf`, `rg` e `nome_genitora`. O CPF pode ser enviado com ou sem máscara; é armazenado apenas com dígitos.

```bash
curl http://localhost:8081/pessoas

curl -X POST http://localhost:8081/pessoas \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'
```

Um contato recebe `pessoa_id`, `tipo` (`telefone` ou `email`), `valor` e, opcionalmente, `descricao` e `principal` (booleano, padrão `false`). A pessoa referenciada deve existir. Não se repete o mesmo tipo e valor para a mesma pessoa; pode haver um contato principal por tipo para cada pessoa.

```bash
curl -X POST http://localhost:8081/contatos \
  -H 'Content-Type: application/json' \
  -d '{"pessoa_id":1,"tipo":"email","valor":"maria@example.com","descricao":"Profissional","principal":true}'

curl http://localhost:8081/pessoas/1/contatos
```

Os exemplos usam o id `1`; consulte `GET /pessoas` e substitua pelo identificador disponível. Requisições de escrita precisam ter corpo JSON. Erros são retornados em JSON; validações de campos usam `422`, recursos inexistentes `404`, método não permitido `405` e tipo de conteúdo incompatível `415`. A origem permitida pelo CORS é configurada em `CORS_ALLOWED_ORIGINS` no `docker-compose.yml`.

## Testes

As suítes podem ser executadas pelos serviços do perfil `testes` do Compose:

```bash
docker compose --profile testes run --rm unidade
docker compose --profile testes run --rm testes
docker compose --profile testes run --rm frontend-testes
```

`unidade` executa testes de unidade e de contrato sem rede; `testes` verifica a API HTTP e depende do backend saudável; `frontend-testes` executa os testes dos módulos JavaScript com Node. Nenhuma instalação de dependências é necessária. Com PHP e Node já instalados, também é possível executar `php backend/tests/unidade.php`, `APP_URL=http://localhost:8081 php backend/tests/rodar.php` e, em `frontend/`, `node tests/rodar.js`.

O README anterior registrava estes resultados de uma execução completa; eles não foram reexecutados nesta revisão:

| Suíte | Resultado registrado |
| --- | --- |
| Unidade e contrato | 14 grupos, 261 casos, 0 falhas |
| HTTP | 22 testes, 143 casos, 0 falhas |
| Frontend | 6 grupos, 91 casos, 0 falhas |

Há ainda um teste de fumaça para o CRUD de pessoas, que requer os containers em execução e `bash` e `curl`:

```bash
./scripts/smoke-test.sh
```

## Aprendizados e decisões

- A separação em `Controller`, `Service` e `Repository` deixa mais claro onde ficam as regras, o tratamento HTTP e o acesso ao banco.
- Interfaces de repositório permitem testar o mesmo contrato com SQLite e com implementações em memória.
- A validação acontece no navegador para orientar o preenchimento e também na API, que continua responsável por proteger os dados recebidos.
- SQLite e Docker Compose permitem executar o projeto sem configurar um servidor de banco separado; o volume mantém os dados entre reinicializações.
- Módulos ES nativos e autoload próprio mantêm o frontend e o backend sem frameworks ou ferramentas de build adicionais.

## Melhorias futuras

Possíveis próximos passos incluem adicionar autenticação e autorização, paginação, migrações versionadas para o banco e exportação de dados em CSV ou Excel. Essas possibilidades não fazem parte das funcionalidades atuais.

## Autoria

O PeopleHub é um projeto acadêmico desenvolvido por uma estudante de Engenharia de Software, a partir de uma aplicação CRUD inicial e como prática dos conceitos estudados na área.
