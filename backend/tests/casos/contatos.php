<?php

declare(strict_types=1);

/**
 * Casos de contatos pela API. Cada teste cria a própria pessoa e apaga no fim;
 * os contatos saem junto, por ON DELETE CASCADE (o que também é testado).
 *
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function contato(int $pessoaId, array $troca = []): array
{
    return $troca + [
        'pessoa_id' => $pessoaId,
        'tipo' => 'telefone',
        'valor' => '(62) 99999-9999',
        'descricao' => 'pessoal',
        'principal' => true,
    ];
}

function testeContatoCriar(): int
{
    $pessoaId = cadastrar(pessoa());

    try {
        $resposta = api('POST', '/contatos', contato($pessoaId));
        $criado = corpo($resposta)['data'] ?? [];

        afirmarIgual(201, $resposta['status'], 'criar contato responde 201');
        afirmarIgual('/contatos/' . ($criado['id'] ?? 0), $resposta['cabecalhos']['location'] ?? '', 'com o Location do novo contato');
        afirmarIgual(
            [$pessoaId, 'telefone', '62999999999', 'pessoal', true],
            [$criado['pessoa_id'] ?? null, $criado['tipo'] ?? null, $criado['valor'] ?? null, $criado['descricao'] ?? null, $criado['principal'] ?? null],
            'e devolve o contato com o telefone só em dígitos',
        );

        $email = corpo(api('POST', '/contatos', contato($pessoaId, [
            'tipo' => 'email', 'valor' => 'Maria@Empresa.com', 'descricao' => 'profissional', 'principal' => false,
        ])))['data'] ?? [];
        afirmarIgual('maria@empresa.com', $email['valor'] ?? '', 'e-mail é gravado em minúsculas');

        $lido = api('GET', '/contatos/' . $criado['id']);
        afirmarIgual(200, $lido['status'], 'consultar contato responde 200');
        afirmarIgual($criado, corpo($lido)['data'] ?? [], 'e devolve o mesmo contato criado');

        $lista = corpo(api('GET', '/contatos'));
        $ids = array_column($lista['data'] ?? [], 'id');
        afirmar('GET /contatos lista os contatos criados', in_array($criado['id'], $ids, true) && in_array($email['id'], $ids, true));
        afirmarIgual(count($lista['data']), $lista['meta']['total'] ?? -1, 'meta.total conta a lista');

        $porPessoa = api('GET', "/pessoas/$pessoaId/contatos");
        $contatos = corpo($porPessoa);
        afirmarIgual(200, $porPessoa['status'], 'listar por pessoa responde 200');
        afirmarIgual([$email['id'], $criado['id']], array_column($contatos['data'] ?? [], 'id'), 'e devolve só os dela, por tipo');
        afirmarIgual(2, $contatos['meta']['total'] ?? -1, 'com meta.total');

        $outra = cadastrar(pessoa());
        afirmarIgual([], corpo(api('GET', "/pessoas/$outra/contatos"))['data'] ?? null, 'pessoa sem contatos devolve lista vazia');
        apagar($outra);
    } finally {
        apagar($pessoaId);
    }

    return 12;
}

function testeContatoInvalido(): int
{
    $pessoaId = cadastrar(pessoa());

    try {
        $recusas = [
            'pessoa inexistente' => [contato(999999999), 'pessoa_id'],
            'pessoa ausente' => [['tipo' => 'email', 'valor' => 'a@b.com'], 'pessoa_id'],
            'tipo inválido' => [contato($pessoaId, ['tipo' => 'fax']), 'tipo'],
            'tipo ausente' => [contato($pessoaId, ['tipo' => '']), 'tipo'],
            'valor vazio' => [contato($pessoaId, ['valor' => '']), 'valor'],
            'telefone inválido' => [contato($pessoaId, ['valor' => '123']), 'valor'],
            'e-mail inválido' => [contato($pessoaId, ['tipo' => 'email', 'valor' => 'sem-arroba']), 'valor'],
            'principal não booleano' => [contato($pessoaId, ['principal' => 'sim']), 'principal'],
            'identificação inválida' => [contato($pessoaId, ['descricao' => '<script>']), 'descricao'],
        ];

        foreach ($recusas as $descricao => [$dados, $campo]) {
            $resposta = api('POST', '/contatos', $dados);
            $erro = corpo($resposta)['error'] ?? [];

            afirmarIgual(422, $resposta['status'], "$descricao responde 422");
            afirmarIgual('validation_error', $erro['code'] ?? '', "$descricao tem o código validation_error");
            afirmar("$descricao aponta o campo $campo", isset($erro['fields'][$campo]), json_encode($erro, JSON_UNESCAPED_UNICODE) ?: '');
        }

        $vazio = requisitar(URL . '/contatos', 'POST', '{}', ['Content-Type' => 'application/json']);
        afirmarIgual(422, $vazio['status'], 'objeto vazio responde 422');
        afirmarIgual(
            ['pessoa_id', 'tipo', 'valor'],
            array_keys(corpo($vazio)['error']['fields'] ?? []),
            'e lista os três campos obrigatórios',
        );

        afirmarIgual(
            [],
            corpo(api('GET', "/pessoas/$pessoaId/contatos"))['data'] ?? null,
            'e nenhuma tentativa inválida é gravada',
        );

        api('POST', '/contatos', contato($pessoaId));
        $repetido = api('POST', '/contatos', contato($pessoaId, ['valor' => '62999999999', 'principal' => false]));
        afirmarIgual(422, $repetido['status'], 'contato repetido da mesma pessoa responde 422');
        afirmar('e aponta o campo valor', isset(corpo($repetido)['error']['fields']['valor']));

        $mal = requisitar(URL . '/contatos', 'POST', '{"pessoa_id":', ['Content-Type' => 'application/json']);
        afirmarIgual(400, $mal['status'], 'JSON malformado em /contatos responde 400');
        $lista = requisitar(URL . '/contatos', 'POST', '[]', ['Content-Type' => 'application/json']);
        afirmarIgual(400, $lista['status'], 'JSON que não é objeto em /contatos responde 400');
        $texto = requisitar(URL . '/contatos', 'POST', 'x', ['Content-Type' => 'text/plain']);
        afirmarIgual(415, $texto['status'], 'Content-Type diferente de JSON em /contatos responde 415');
    } finally {
        apagar($pessoaId);
    }

    return 9 * 3 + 2 + 1 + 2 + 3;
}

function testeContatoAtualizarRemover(): int
{
    $pessoaId = cadastrar(pessoa());
    $outraId = cadastrar(pessoa());

    try {
        $primeiro = corpo(api('POST', '/contatos', contato($pessoaId)))['data'];
        $segundo = corpo(api('POST', '/contatos', contato($pessoaId, ['valor' => '6233334444', 'descricao' => 'comercial'])))['data'];

        $principais = array_column(corpo(api('GET', "/pessoas/$pessoaId/contatos"))['data'], 'principal', 'id');
        ksort($principais);
        afirmarIgual([$primeiro['id'] => false, $segundo['id'] => true], $principais, 'novo principal desmarca o anterior do mesmo tipo');

        $atualizar = api('PUT', '/contatos/' . $primeiro['id'], contato($pessoaId, [
            'valor' => '(62) 98888-7777', 'descricao' => 'celular', 'principal' => false,
        ]));
        $novo = corpo($atualizar)['data'] ?? [];
        afirmarIgual(200, $atualizar['status'], 'atualizar responde 200');
        afirmarIgual(['62988887777', 'celular', false], [$novo['valor'] ?? null, $novo['descricao'] ?? null, $novo['principal'] ?? null], 'e devolve o contato alterado');
        afirmarIgual($novo, corpo(api('GET', '/contatos/' . $primeiro['id']))['data'] ?? [], 'a alteração fica gravada');

        $mover = api('PUT', '/contatos/' . $primeiro['id'], contato($outraId, ['valor' => '62988887777']));
        afirmarIgual($outraId, corpo($mover)['data']['pessoa_id'] ?? null, 'atualizar permite trocar a pessoa vinculada');

        $invalida = api('PUT', '/contatos/' . $primeiro['id'], contato($pessoaId, ['tipo' => 'fax']));
        afirmarIgual(422, $invalida['status'], 'atualizar com dados inválidos responde 422');
        $semPessoa = api('PUT', '/contatos/' . $primeiro['id'], contato(999999999));
        afirmarIgual(422, $semPessoa['status'], 'atualizar para pessoa inexistente responde 422');

        $remover = api('DELETE', '/contatos/' . $segundo['id']);
        afirmarIgual(204, $remover['status'], 'remover responde 204');
        afirmarIgual('', $remover['corpo'], 'sem corpo');
        afirmarIgual(404, api('GET', '/contatos/' . $segundo['id'])['status'], 'e o contato some');
        afirmarIgual(404, api('DELETE', '/contatos/' . $segundo['id'])['status'], 'remover de novo responde 404');
    } finally {
        apagar($pessoaId);
        apagar($outraId);
    }

    return 11;
}

function testeContatoInexistente(): int
{
    foreach (
        [
            'consultar' => ['GET', '/contatos/999999999', null],
            'atualizar' => ['PUT', '/contatos/999999999', contato(1)],
            'remover' => ['DELETE', '/contatos/999999999', null],
            'listar de pessoa inexistente' => ['GET', '/pessoas/999999999/contatos', null],
        ] as $descricao => [$metodo, $caminho, $dados]
    ) {
        $resposta = api($metodo, $caminho, $dados);

        afirmarIgual(404, $resposta['status'], "$descricao inexistente responde 404");
        afirmarIgual('not_found', corpo($resposta)['error']['code'] ?? '', "$descricao tem o código not_found");
    }

    $naoNumerico = api('GET', '/contatos/abc');
    afirmarIgual(404, $naoNumerico['status'], 'id não numérico responde 404');
    afirmarIgual('route_not_found', corpo($naoNumerico)['error']['code'] ?? '', 'com o código route_not_found');

    $metodo = api('PATCH', '/contatos/1');
    afirmarIgual(405, $metodo['status'], 'método não permitido em /contatos/{id} responde 405');
    afirmarContem('PUT', $metodo['cabecalhos']['allow'] ?? '', 'e informa os métodos no Allow');

    return 12;
}

function testeContatoIntegridade(): int
{
    $pessoaId = cadastrar(pessoa());
    $outraId = cadastrar(pessoa());

    try {
        $contato = corpo(api('POST', '/contatos', contato($pessoaId)))['data'];
        $preservado = corpo(api('POST', '/contatos', contato($outraId)))['data'];

        afirmarIgual(204, api('DELETE', "/pessoas/$pessoaId")['status'], 'remover pessoa com contatos continua respondendo 204');
        afirmarIgual(404, api('GET', "/pessoas/$pessoaId")['status'], 'a pessoa some');
        afirmarIgual(404, api('GET', '/contatos/' . $contato['id'])['status'], 'e os contatos dela somem junto (CASCADE)');
        afirmarIgual(200, api('GET', '/contatos/' . $preservado['id'])['status'], 'os contatos de outra pessoa são preservados');

        $orfao = api('POST', '/contatos', contato($pessoaId));
        afirmarIgual(422, $orfao['status'], 'não é possível criar contato para a pessoa removida');
    } finally {
        apagar($pessoaId);
        apagar($outraId);
    }

    return 5;
}
