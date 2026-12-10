<?php

declare(strict_types=1);

use App\Domain\Contato;
use App\Domain\ContatoValidator;
use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Domain\TipoContato;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PdoContatoRepository;
use App\Repository\PdoPessoaRepository;
use App\Service\ContatoService;

/**
 * Validação, serviço e integridade referencial do módulo de contatos.
 *
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function contatoValido(array $troca = []): array
{
    return $troca + [
        'pessoa_id' => 1,
        'tipo' => 'telefone',
        'valor' => '(62) 99999-9999',
        'descricao' => 'pessoal',
        'principal' => true,
    ];
}

function testeContatoValidacao(): int
{
    $casos = 0;
    $validador = new ContatoValidator();

    $resultado = $validador->validar(contatoValido());
    afirmarIgual(true, $resultado->valido(), 'aceita um telefone válido');
    $casos++;
    afirmarIgual(
        [1, 'telefone', '62999999999', 'pessoal', true],
        array_values($resultado->dados()),
        'normaliza o telefone para dígitos e preserva os demais campos',
    );
    $casos++;

    $email = $validador->validar(contatoValido(['tipo' => 'EMAIL', 'valor' => ' Maria@Empresa.COM ']));
    afirmarIgual(
        ['email', 'maria@empresa.com', []],
        [$email->dados()['tipo'], $email->dados()['valor'], $email->erros()],
        'aceita e-mail e o normaliza para minúsculas',
    );
    $casos++;

    $minimo = $validador->validar(['pessoa_id' => '3', 'tipo' => 'email', 'valor' => 'a@b.co']);
    afirmarIgual(
        [true, 3, '', false],
        [$minimo->valido(), $minimo->dados()['pessoa_id'], $minimo->dados()['descricao'], $minimo->dados()['principal']],
        'identificação e principal são opcionais; pessoa_id aceita dígitos em texto',
    );
    $casos++;

    $recusas = [
        'pessoa ausente' => [['pessoa_id' => null], 'pessoa_id', 'A pessoa vinculada é obrigatória.'],
        'pessoa zero' => [['pessoa_id' => 0], 'pessoa_id', 'A pessoa vinculada é inválida.'],
        'pessoa texto' => [['pessoa_id' => 'abc'], 'pessoa_id', 'A pessoa vinculada é inválida.'],
        'pessoa decimal' => [['pessoa_id' => 1.5], 'pessoa_id', 'A pessoa vinculada é inválida.'],
        'tipo vazio' => [['tipo' => ''], 'tipo', 'O tipo de contato é obrigatório.'],
        'tipo desconhecido' => [['tipo' => 'fax'], 'tipo', 'O tipo de contato deve ser telefone ou email.'],
        'valor vazio' => [['valor' => ''], 'valor', 'O valor do contato é obrigatório.'],
        'valor só espaços' => [['valor' => '   '], 'valor', 'O valor do contato é obrigatório.'],
        'telefone com letras' => [['valor' => '6299999abcd'], 'valor', 'O telefone contém caracteres inválidos.'],
        'telefone curto' => [['valor' => '9999-9999'], 'valor', 'O telefone deve ter DDD e 10 ou 11 dígitos.'],
        'telefone longo' => [['valor' => '629999999999'], 'valor', 'O telefone deve ter DDD e 10 ou 11 dígitos.'],
        'celular sem nono dígito' => [['valor' => '62899999999'], 'valor', 'O telefone informado é inválido.'],
        'ddd com zero' => [['valor' => '0299999999'], 'valor', 'O telefone informado é inválido.'],
        'email sem arroba' => [['tipo' => 'email', 'valor' => 'maria.email.com'], 'valor', 'O e-mail informado é inválido.'],
        'email sem domínio' => [['tipo' => 'email', 'valor' => 'maria@'], 'valor', 'O e-mail informado é inválido.'],
        'email com espaço' => [['tipo' => 'email', 'valor' => 'ma ria@email.com'], 'valor', 'O e-mail informado é inválido.'],
        'identificação longa' => [['descricao' => str_repeat('a', 61)], 'descricao', 'A identificação deve ter no máximo 60 caracteres.'],
        'identificação com símbolo' => [['descricao' => '<b>'], 'descricao', 'A identificação contém caracteres inválidos.'],
        'principal em texto' => [['principal' => 'true'], 'principal', 'O campo principal deve ser verdadeiro ou falso.'],
        'principal numérico' => [['principal' => 1], 'principal', 'O campo principal deve ser verdadeiro ou falso.'],
        'principal nulo' => [['principal' => null], 'principal', 'O campo principal deve ser verdadeiro ou falso.'],
    ];

    foreach ($recusas as $descricao => [$troca, $campo, $mensagem]) {
        $erros = $validador->validar(contatoValido($troca))->erros();
        afirmarIgual([$campo => $mensagem], $erros, "recusa $descricao com a mensagem no campo certo");
        $casos++;
    }

    $naoTexto = $validador->validar(contatoValido(['valor' => ['62999999999']]));
    afirmarIgual(
        'O valor do contato é obrigatório.',
        $naoTexto->erros()['valor'] ?? '',
        'valor que não é texto conta como vazio',
    );
    $casos++;

    $tudoErrado = $validador->validar([]);
    afirmarIgual(
        ['pessoa_id', 'tipo', 'valor'],
        array_keys($tudoErrado->erros()),
        'corpo vazio devolve os três campos obrigatórios',
    );
    $casos++;

    return $casos;
}

/**
 * @return array{0: ContatoRepositoryEmMemoria, 1: PessoaRepositoryEmMemoria, 2: ContatoService}
 */
function contatoServicoDeTeste(): array
{
    $contatos = new ContatoRepositoryEmMemoria();
    $pessoas = new PessoaRepositoryEmMemoria();
    $pessoas->criar(new Pessoa(null, 'Maria da Silva', new Cpf('111.444.777-35'), 'MG-1234', 'Ana Lima'));
    $pessoas->criar(new Pessoa(null, 'João Souza', new Cpf('529.982.247-25'), 'SP-1234', 'Rita Souza'));

    return [$contatos, $pessoas, new ContatoService($contatos, $pessoas, new ContatoValidator())];
}

function testeContatoServico(): int
{
    $casos = 0;
    [, , $servico] = contatoServicoDeTeste();

    afirmarIgual([], $servico->listar(), 'lista vazia quando não há contatos');
    $casos++;

    $celular = $servico->criar(contatoValido());
    afirmarIgual(
        [1, 1, 'telefone', '62999999999', true],
        [$celular->id(), $celular->pessoaId(), $celular->tipo()->value, $celular->valor(), $celular->principal()],
        'criar grava e devolve o contato com id e telefone normalizado',
    );
    $casos++;
    afirmarIgual('62999999999', $servico->buscar(1)->valor(), 'buscar devolve o contato pelo id');
    $casos++;

    $semPessoa = capturar(static fn () => $servico->criar(contatoValido(['pessoa_id' => 99])));
    afirmar('pessoa inexistente vira ValidationException', $semPessoa instanceof ValidationException);
    $casos++;
    afirmarIgual(
        ['pessoa_id' => 'A pessoa informada não existe.'],
        $semPessoa instanceof ValidationException ? $semPessoa->fields() : [],
        'com a mensagem no campo pessoa_id',
    );
    $casos++;
    afirmarIgual(1, count($servico->listar()), 'e nada é gravado para a pessoa inexistente');
    $casos++;

    $duplicado = capturar(static fn () => $servico->criar(contatoValido(['valor' => '62 99999-9999', 'principal' => false])));
    afirmarIgual(
        ['valor' => 'Esta pessoa já possui este contato.'],
        $duplicado instanceof ValidationException ? $duplicado->fields() : [],
        'o mesmo contato da mesma pessoa é recusado no campo valor, mesmo com outra formatação',
    );
    $casos++;

    $outraPessoa = $servico->criar(contatoValido(['pessoa_id' => 2]));
    afirmarIgual(2, $outraPessoa->pessoaId(), 'a mesma pessoa não impede outra de ter o mesmo número');
    $casos++;

    $invalido = capturar(static fn () => $servico->criar(['pessoa_id' => 99, 'tipo' => 'fax', 'valor' => '']));
    $campos = $invalido instanceof ValidationException ? array_keys($invalido->fields()) : [];
    sort($campos);
    afirmarIgual(['pessoa_id', 'tipo', 'valor'], $campos, 'dados inválidos chegam juntos, um erro por campo');
    $casos++;

    $segundo = $servico->criar(contatoValido(['valor' => '(62) 98888-7777', 'descricao' => 'outro']));
    afirmarIgual(
        [true, false],
        [$servico->buscar((int) $segundo->id())->principal(), $servico->buscar(1)->principal()],
        'um novo principal do mesmo tipo desmarca o anterior',
    );
    $casos++;

    afirmarIgual([3, 1], array_map(
        static fn (Contato $contato): ?int => $contato->id(),
        $servico->listarPorPessoa(1),
    ), 'listarPorPessoa devolve só os contatos da pessoa, principal primeiro');
    $casos++;
    afirmarIgual(1, count($servico->listarPorPessoa(2)), 'listarPorPessoa respeita a pessoa pedida');
    $casos++;
    $pessoaAusente = capturar(static fn () => $servico->listarPorPessoa(99));
    afirmar('listarPorPessoa de pessoa inexistente vira NotFoundException', $pessoaAusente instanceof NotFoundException);
    $casos++;

    $ausente = capturar(static fn () => $servico->buscar(99));
    afirmar('buscar id ausente vira NotFoundException', $ausente instanceof NotFoundException);
    $casos++;
    $antes = capturar(static fn () => $servico->atualizar(99, ['valor' => '']));
    afirmar('atualizar id ausente responde 404 antes de reclamar dos campos', $antes instanceof NotFoundException);
    $casos++;

    $alterado = $servico->atualizar(1, contatoValido(['valor' => '(62) 3333-4444', 'descricao' => 'comercial', 'principal' => false]));
    afirmarIgual(
        ['6233334444', 'comercial', false],
        [$alterado->valor(), $alterado->descricao(), $servico->buscar(1)->principal()],
        'atualizar grava os campos novos',
    );
    $casos++;

    $mesmoValor = $servico->atualizar(1, contatoValido(['valor' => '(62) 3333-4444', 'principal' => false]));
    afirmarIgual(1, $mesmoValor->id(), 'atualizar mantendo o próprio valor não conta como duplicado');
    $casos++;

    $roubo = capturar(static fn () => $servico->atualizar(1, contatoValido(['valor' => '62988887777'])));
    afirmar(
        'atualizar para o valor de outro contato da pessoa é recusado',
        $roubo instanceof ValidationException && isset($roubo->fields()['valor']),
    );
    $casos++;

    $removerAusente = capturar(static fn () => $servico->remover(99));
    afirmar('remover id ausente vira NotFoundException', $removerAusente instanceof NotFoundException);
    $casos++;
    $servico->remover(1);
    afirmarIgual(2, count($servico->listar()), 'remover tira o contato da coleção');
    $casos++;

    return $casos;
}

function testeContatoIntegridade(): int
{
    $casos = 0;
    $pdo = bancoEmMemoria();
    $pessoas = new PdoPessoaRepository($pdo);
    $contatos = new PdoContatoRepository($pdo);

    $maria = $pessoas->criar(new Pessoa(null, 'Maria da Silva', new Cpf('111.444.777-35'), 'MG-1234', 'Ana Lima'));
    $joao = $pessoas->criar(new Pessoa(null, 'João Souza', new Cpf('529.982.247-25'), 'SP-1234', 'Rita Souza'));
    $contatos->criar(new Contato(null, (int) $maria->id(), TipoContato::Email, 'maria@email.com', '', true));
    $contatos->criar(new Contato(null, (int) $maria->id(), TipoContato::Telefone, '62999999999', '', false));
    $contatos->criar(new Contato(null, (int) $joao->id(), TipoContato::Email, 'joao@email.com', '', false));

    $orfao = capturar(static fn (): Contato => $contatos->criar(
        new Contato(null, 999, TipoContato::Email, 'orfao@email.com', '', false),
    ));
    afirmar(
        'o banco recusa contato de pessoa inexistente',
        $orfao instanceof PDOException && (string) $orfao->getCode() === '23000',
        'recebi ' . $orfao::class,
    );
    $casos++;
    afirmarIgual(3, count($contatos->todos()), 'e a transação do contato recusado é desfeita');
    $casos++;

    $movido = capturar(static fn (): bool => $contatos->atualizar(
        new Contato(1, 999, TipoContato::Email, 'maria@email.com', '', true),
    ));
    afirmar('o banco recusa mover um contato para pessoa inexistente', $movido instanceof PDOException);
    $casos++;
    afirmarIgual((int) $maria->id(), $contatos->buscar(1)?->pessoaId(), 'e o contato continua com a pessoa original');
    $casos++;

    $semTipo = capturar(static fn () => $pdo->exec(
        "INSERT INTO contatos (pessoa_id, tipo, valor) VALUES ({$maria->id()}, 'fax', '123')",
    ));
    afirmar('o CHECK do banco recusa tipo fora da lista', $semTipo instanceof PDOException);
    $casos++;
    $semValor = capturar(static fn () => $pdo->exec(
        "INSERT INTO contatos (pessoa_id, tipo, valor) VALUES ({$maria->id()}, 'email', '  ')",
    ));
    afirmar('o CHECK do banco recusa valor em branco', $semValor instanceof PDOException);
    $casos++;
    $doisPrincipais = capturar(static fn () => $pdo->exec(
        "INSERT INTO contatos (pessoa_id, tipo, valor, principal) VALUES ({$maria->id()}, 'email', 'b@b.com', 1)",
    ));
    afirmar('o índice parcial recusa dois principais do mesmo tipo', $doisPrincipais instanceof PDOException);
    $casos++;

    afirmarIgual(true, $pessoas->remover((int) $maria->id()), 'remover a pessoa continua funcionando');
    $casos++;
    afirmarIgual([], $contatos->porPessoa((int) $maria->id()), 'e remove os contatos dela (ON DELETE CASCADE)');
    $casos++;
    afirmarIgual(1, count($contatos->todos()), 'sem afetar os contatos de outras pessoas');
    $casos++;
    afirmarIgual(
        'João Souza',
        $pessoas->buscar((int) $joao->id())?->nome(),
        'nem as outras pessoas',
    );
    $casos++;

    return $casos;
}
