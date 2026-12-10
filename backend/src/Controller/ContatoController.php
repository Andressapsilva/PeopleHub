<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Contato;
use App\Http\ContatoPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\ContatoService;

/**
 * Camada HTTP: traduz requisição em chamadas de serviço
 * e serviço em resposta JSON.
 */
final class ContatoController
{
    public function __construct(private readonly ContatoService $service)
    {
    }

    public function index(): Response
    {
        return $this->lista($this->service->listar());
    }

    public function porPessoa(int $pessoaId): Response
    {
        return $this->lista($this->service->listarPorPessoa($pessoaId));
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => ContatoPresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $contato = $this->service->criar($request->json());

        return Response::json(
            ['data' => ContatoPresenter::toArray($contato)],
            201,
            ['Location' => '/contatos/' . $contato->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => ContatoPresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }

    /**
     * @param Contato[] $contatos
     */
    private function lista(array $contatos): Response
    {
        return Response::json([
            'data' => array_map(
                static fn (Contato $contato): array => ContatoPresenter::toArray($contato),
                $contatos,
            ),
            'meta' => ['total' => count($contatos)],
        ]);
    }
}
