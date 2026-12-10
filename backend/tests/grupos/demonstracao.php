<?php

declare(strict_types=1);

use App\Database\DemoSeeder;
use App\Domain\ContatoValidator;
use App\Domain\Cpf;
use App\Domain\PessoaValidator;

/** @return array{int, int} total de pessoas e de contatos */
function totaisDemo(PDO $pdo): array
{
    return [
        (int) $pdo->query('SELECT COUNT(*) FROM pessoas')->fetchColumn(),
        (int) $pdo->query('SELECT COUNT(*) FROM contatos')->fetchColumn(),
    ];
}

/** Carga de demonstração: dados válidos, idempotente e sem tocar em bancos com registros. */
function testeDemonstracao(): int
{
    $casos = 0;

    $pessoas = new PessoaValidator();
    $contatos = new ContatoValidator();
    $cpfs = [];
    $esperadoContatos = 0;

    foreach (DemoSeeder::PESSOAS as $dados) {
        $resultado = $pessoas->validar($dados);
        afirmarIgual([], $resultado->erros(), 'a pessoa de demonstração passa no validador: ' . $dados['nome']);
        $casos++;
        afirmar('CPF matematicamente válido: ' . $dados['cpf'], (new Cpf($dados['cpf']))->valido());
        $casos++;
        $cpfs[] = $dados['cpf'];

        foreach ($dados['contatos'] as $contato) {
            $esperadoContatos++;
            $resultado = $contatos->validar($contato + ['pessoa_id' => 1]);
            afirmarIgual([], $resultado->erros(), 'contato válido: ' . $contato['valor']);
            afirmarIgual($contato['valor'], $resultado->dados()['valor'], 'valor já está normalizado: ' . $contato['valor']);
            $casos += 2;
            if ($contato['tipo'] === 'email') {
                afirmar('e-mail em domínio reservado: ' . $contato['valor'], preg_match('/@example\.(com|org|net)$/', $contato['valor']) === 1);
                $casos++;
            }
        }
    }

    afirmarIgual(4, count(DemoSeeder::PESSOAS), 'são 4 pessoas de demonstração');
    afirmarIgual(count($cpfs), count(array_unique($cpfs)), 'CPFs não se repetem');
    $casos += 2;

    // Instalação limpa.
    $pdo = bancoEmMemoria();
    $carga = DemoSeeder::carregar($pdo);
    afirmarIgual(['pessoas' => 4, 'contatos' => $esperadoContatos], $carga, 'banco vazio recebe a carga completa');
    afirmarIgual([4, $esperadoContatos], totaisDemo($pdo), 'os totais do banco batem com a carga');
    $casos += 2;

    $vinculos = $pdo->query(
        'SELECT p.cpf AS cpf, c.valor AS valor, c.descricao AS descricao, c.principal AS principal
         FROM contatos c JOIN pessoas p ON p.id = c.pessoa_id ORDER BY c.id',
    )->fetchAll();
    $esperado = [];
    foreach (DemoSeeder::PESSOAS as $dados) {
        foreach ($dados['contatos'] as $contato) {
            $esperado[] = [$dados['cpf'], $contato['valor'], $contato['descricao'], (int) $contato['principal']];
        }
    }
    afirmarIgual(
        $esperado,
        array_map(static fn (array $l): array => [$l['cpf'], $l['valor'], $l['descricao'], (int) $l['principal']], $vinculos),
        'cada contato ficou ligado à pessoa correta',
    );
    afirmarIgual([], $pdo->query('PRAGMA foreign_key_check')->fetchAll(), 'sem violações de chave estrangeira');
    $casos += 2;

    // Reinício: não duplica nem repõe nada.
    afirmarIgual(['pessoas' => 0, 'contatos' => 0], DemoSeeder::carregar($pdo), 'segunda execução não insere nada');
    afirmarIgual([4, $esperadoContatos], totaisDemo($pdo), 'sem duplicação após reiniciar');
    $casos += 2;

    // Alterações do usuário sobrevivem ao reinício.
    $pdo->exec("UPDATE pessoas SET nome = 'Nome Editado' WHERE cpf = '39053344705'");
    $pdo->exec("DELETE FROM pessoas WHERE cpf = '74825913032'");
    $depois = totaisDemo($pdo);
    DemoSeeder::carregar($pdo);
    afirmarIgual($depois, totaisDemo($pdo), 'edição e exclusão do usuário não são desfeitas');
    afirmarIgual(
        'Nome Editado',
        $pdo->query("SELECT nome FROM pessoas WHERE cpf = '39053344705'")->fetchColumn(),
        'o nome editado é preservado',
    );
    $casos += 2;

    // Apagar tudo não faz a demonstração voltar.
    $pdo->exec('DELETE FROM pessoas');
    DemoSeeder::carregar($pdo);
    afirmarIgual([0, 0], totaisDemo($pdo), 'banco esvaziado pelo usuário continua vazio');
    $casos++;

    // Banco que já tem registros: nada é inserido, nada é alterado.
    $existente = bancoEmMemoria();
    $existente->exec("INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES ('Pessoa Real', '52998224725', 'RG-1', 'Mãe Real')");
    afirmarIgual(['pessoas' => 0, 'contatos' => 0], DemoSeeder::carregar($existente), 'banco com dados não recebe a carga');
    afirmarIgual([1, 0], totaisDemo($existente), 'o registro existente é a única linha');
    afirmarIgual(DemoSeeder::VERSAO, (int) $existente->query('PRAGMA user_version')->fetchColumn(), 'o marcador é gravado mesmo sem carga');
    $existente->exec('DELETE FROM pessoas');
    DemoSeeder::carregar($existente);
    afirmarIgual([0, 0], totaisDemo($existente), 'esvaziar um banco já existente também não dispara a carga');
    $casos += 4;

    return $casos;
}
