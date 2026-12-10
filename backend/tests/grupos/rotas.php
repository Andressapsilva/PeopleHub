<?php

declare(strict_types=1);

use App\Exception\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Routes;

/**
 * O roteador e a tabela de rotas, sem servidor HTTP.
 *
 * Dois pontos fixados aqui: (1) {id:int} recusa valor não numérico antes de
 * qualquer consulta; (2) o controller é uma fábrica, então /health e 404 não
 * constroem o controller nem abrem conexão com o banco.
 */

function pedidoDeTeste(string $metodo, string $caminho): Request
{
    $_SERVER['REQUEST_METHOD'] = $metodo;
    $_SERVER['REQUEST_URI'] = $caminho;
    $_SERVER['CONTENT_TYPE'] = 'application/json';

    return Request::fromGlobals();
}

function testeRotas(): int
{
    $casos = 0;
    $construcoes = 0;

    $construcoesContatos = 0;

    $router = new Router();

    Routes::register($router, static function () use (&$construcoes): never {
        $construcoes++;

        throw new RuntimeException('a fábrica não deveria ser chamada');
    }, static function () use (&$construcoesContatos): never {
        $construcoesContatos++;

        throw new RuntimeException('a fábrica de contatos não deveria ser chamada');
    });

    $health = $router->dispatch(pedidoDeTeste('GET', '/health'));
    afirmarIgual(200, $health->status, '/health responde 200');
    $casos++;
    afirmarIgual(0, $construcoes, '/health não constrói o controller nem abre PDO');
    $casos++;

    $ausente = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/pessoas/abc')));
    afirmar(
        'id não numérico não casa com {id:int}',
        $ausente instanceof HttpException
            && $ausente->status() === 404
            && $ausente->errorCode() === 'route_not_found',
        'recebi ' . $ausente::class,
    );
    $casos++;
    afirmarIgual(0, $construcoes, 'e o controller segue sem ser construído');
    $casos++;

    $disparou = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/pessoas')));
    afirmar(
        'a fábrica é chamada quando a rota casa',
        $disparou instanceof RuntimeException,
        'recebi ' . $disparou::class,
    );
    $casos++;
    afirmarIgual(1, $construcoes, 'uma única vez por requisição');
    $casos++;

    $contato = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/contatos/1')));
    afirmar('/contatos/{id} aciona só a fábrica de contatos', $contato instanceof RuntimeException);
    $casos++;
    afirmarIgual([1, 1], [$construcoes, $construcoesContatos], 'e a de pessoas não é construída');
    $casos++;

    $porPessoa = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/pessoas/7/contatos')));
    afirmar('/pessoas/{id}/contatos aciona a fábrica de contatos', $porPessoa instanceof RuntimeException);
    $casos++;
    afirmarIgual(2, $construcoesContatos, 'uma vez por requisição');
    $casos++;

    $idInvalido = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/contatos/abc')));
    afirmar(
        'id de contato não numérico não casa com {id:int}',
        $idInvalido instanceof HttpException && $idInvalido->errorCode() === 'route_not_found',
        'recebi ' . $idInvalido::class,
    );
    $casos++;
    afirmarIgual(2, $construcoesContatos, 'e a fábrica de contatos não é chamada');
    $casos++;

    $tipoInvalido = capturar(static function (): void {
        (new Router())->get('/x/{id:uuid}', static fn (): Response => Response::json([]));
    });
    afirmar(
        'tipo de parâmetro desconhecido falha no registro da rota',
        $tipoInvalido instanceof InvalidArgumentException,
        'recebi ' . $tipoInvalido::class,
    );
    $casos++;

    unset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER['CONTENT_TYPE']);

    return $casos;
}
