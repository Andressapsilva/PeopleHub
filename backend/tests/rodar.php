<?php

declare(strict_types=1);

/**
 * Suíte HTTP: o contrato visto de fora, como o frontend vê.
 *
 *   php backend/tests/rodar.php
 *   docker compose --profile testes run --rm testes
 *
 * Roda contra o container já no ar (APP_URL) e contra o banco de verdade.
 * Os casos ficam em casos/crud.php e casos/protocolo.php; o apoio (pedido,
 * CPF novo, pessoa descartável) em apoioHttp.php.
 */

require __DIR__ . '/assertivas.php';
require __DIR__ . '/http.php';
require __DIR__ . '/apoioHttp.php';
require __DIR__ . '/casos/crud.php';
require __DIR__ . '/casos/protocolo.php';
require __DIR__ . '/casos/contatos.php';

define('URL', rtrim(getenv('APP_URL') ?: 'http://localhost:8081', '/'));
define('ORIGEM', getenv('ORIGEM_PERMITIDA') ?: 'http://localhost:8080');

$testes = [
    'health' => 'testeHealth',
    'lista' => 'testeLista',
    'criar' => 'testeCriar',
    'criar inválido' => 'testeCriarInvalido',
    'cpf repetido' => 'testeCpfRepetido',
    'buscar' => 'testeBuscar',
    'atualizar' => 'testeAtualizar',
    'remover' => 'testeRemover',
    'rota inexistente' => 'testeRotaInexistente',
    'método não permitido' => 'testeMetodoNaoPermitido',
    'json inválido' => 'testeJsonInvalido',
    'estrutura json inválida' => 'testeJsonComEstruturaInvalida',
    'tipo de conteúdo' => 'testeTipoDeConteudo',
    'tipo de conteúdo sem caixa' => 'testeTipoDeConteudoSemCaixa',
    'id não numérico' => 'testeIdNaoNumerico',
    'cors' => 'testeCors',
    'conteúdo json' => 'testeConteudoJson',
    'contatos: criar e consultar' => 'testeContatoCriar',
    'contatos: dados inválidos' => 'testeContatoInvalido',
    'contatos: atualizar e remover' => 'testeContatoAtualizarRemover',
    'contatos: inexistente' => 'testeContatoInexistente',
    'contatos: integridade' => 'testeContatoIntegridade',
];

$inicio = hrtime(true);
$falhas = 0;
$casos = 0;

foreach ($testes as $nome => $funcao) {
    try {
        $quantos = $funcao();
        $casos += $quantos;
        echo "ok    $nome ($quantos casos)\n";
    } catch (Throwable $erro) {
        $falhas++;
        echo "FALHA $nome\n      "
            . str_replace("\n", "\n      ", $erro->getMessage()) . "\n";
    }
}

$duracao = (hrtime(true) - $inicio) / 1e6;

echo "\n" . count($testes) . " testes, $casos casos, $falhas falha(s) em "
    . number_format($duracao, 1, ',', '.') . " ms\n";

exit($falhas === 0 ? 0 : 1);
