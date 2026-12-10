<?php

declare(strict_types=1);

namespace App;

use App\Controller\ContatoController;
use App\Controller\PessoaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 * Separada do Bootstrap para que um novo endpoint não exija
 * editar a composição de dependências.
 *
 * Os controllers entram como fábricas (callable): só são construídos quando uma
 * rota do seu recurso casa. /health e caminhos inexistentes não abrem conexão
 * com o banco.
 */
final class Routes
{
    /**
     * @param callable(): PessoaController $controller
     * @param callable(): ContatoController $contatos
     */
    public static function register(Router $router, callable $controller, callable $contatos): void
    {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        $router->get('/pessoas', static fn (): Response => $controller()->index());
        $router->post('/pessoas', static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );
        $router->get(
            '/pessoas/{id:int}/contatos',
            static fn (Request $request, array $params): Response => $contatos()->porPessoa((int) $params['id']),
        );

        $router->get('/contatos', static fn (): Response => $contatos()->index());
        $router->post('/contatos', static fn (Request $request): Response => $contatos()->store($request));

        $router->get(
            '/contatos/{id:int}',
            static fn (Request $request, array $params): Response => $contatos()->show((int) $params['id']),
        );
        $router->put(
            '/contatos/{id:int}',
            static fn (Request $request, array $params): Response => $contatos()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/contatos/{id:int}',
            static fn (Request $request, array $params): Response => $contatos()->destroy((int) $params['id']),
        );
    }
}
