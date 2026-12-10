<?php

declare(strict_types=1);

use App\Domain\Contato;
use App\Domain\TipoContato;
use App\Repository\ContatoRepository;

/**
 * O contrato de ContatoRepository, escrito uma vez e rodado contra as duas
 * implementações (SQLite e dublê em memória), como o contrato de pessoas.
 *
 * $maria e $joao são ids de pessoas que já existem: o SQLite recusa contato
 * de pessoa inexistente, e o contrato não pode depender de a implementação ser
 * permissiva.
 */
function contratoContato(ContatoRepository $repositorio, string $onde, int $maria, int $joao): int
{
    $casos = 0;
    $ids = static fn (array $contatos): array => array_map(
        static fn (Contato $contato): ?int => $contato->id(),
        $contatos,
    );

    afirmarIgual([], $repositorio->todos(), "[$onde] a coleção começa vazia");
    $casos++;

    $celular = $repositorio->criar(
        new Contato(null, $maria, TipoContato::Telefone, '62999999999', 'pessoal', true),
    );
    afirmar("[$onde] criar devolve o contato com o id gravado", $celular->id() !== null);
    $casos++;
    afirmarIgual(
        [$maria, 'telefone', '62999999999', 'pessoal', true],
        [$celular->pessoaId(), $celular->tipo()->value, $celular->valor(), $celular->descricao(), $celular->principal()],
        "[$onde] criar devolve os campos inteiros",
    );
    $casos++;

    $lido = $repositorio->buscar((int) $celular->id());
    afirmar(
        "[$onde] buscar devolve o contato gravado",
        $lido instanceof Contato && $lido->valor() === '62999999999' && $lido->principal() === true,
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscar(999), "[$onde] buscar de id ausente devolve null");
    $casos++;

    $fixo = $repositorio->criar(new Contato(null, $maria, TipoContato::Telefone, '6233334444', 'comercial', false));
    $email = $repositorio->criar(new Contato(null, $maria, TipoContato::Email, 'maria@email.com', '', true));
    $outro = $repositorio->criar(new Contato(null, $joao, TipoContato::Email, 'joao@email.com', '', false));

    afirmarIgual(
        [$email->id(), $celular->id(), $fixo->id(), $outro->id()],
        $ids($repositorio->todos()),
        "[$onde] todos ordena por pessoa, tipo, principal e id",
    );
    $casos++;
    afirmarIgual(
        [$email->id(), $celular->id(), $fixo->id()],
        $ids($repositorio->porPessoa($maria)),
        "[$onde] porPessoa devolve só os contatos da pessoa, por tipo e principal",
    );
    $casos++;
    afirmarIgual([], $repositorio->porPessoa(999), "[$onde] porPessoa de pessoa sem contatos devolve lista vazia");
    $casos++;

    afirmarIgual(
        (int) $fixo->id(),
        $repositorio->buscarDuplicado($maria, TipoContato::Telefone, '6233334444')?->id(),
        "[$onde] buscarDuplicado acha pela trinca pessoa, tipo e valor",
    );
    $casos++;
    afirmarIgual(
        null,
        $repositorio->buscarDuplicado($joao, TipoContato::Telefone, '6233334444'),
        "[$onde] e o mesmo valor em outra pessoa não é duplicado",
    );
    $casos++;

    // Um único principal por pessoa e tipo: o novo desmarca o anterior.
    $novoPrincipal = $repositorio->criar(new Contato(null, $maria, TipoContato::Telefone, '62988887777', 'outro', true));
    afirmarIgual(
        [true, false, false],
        [
            $repositorio->buscar((int) $novoPrincipal->id())?->principal(),
            $repositorio->buscar((int) $celular->id())?->principal(),
            $repositorio->buscar((int) $fixo->id())?->principal(),
        ],
        "[$onde] criar um principal desmarca o anterior do mesmo tipo",
    );
    $casos++;
    afirmarIgual(
        true,
        $repositorio->buscar((int) $email->id())?->principal(),
        "[$onde] e o principal de outro tipo não é afetado",
    );
    $casos++;

    $promovido = new Contato((int) $fixo->id(), $maria, TipoContato::Telefone, '6233334444', 'comercial', true);
    afirmarIgual(true, $repositorio->atualizar($promovido), "[$onde] atualizar de id existente devolve true");
    $casos++;
    afirmarIgual(
        [true, false],
        [
            $repositorio->buscar((int) $fixo->id())?->principal(),
            $repositorio->buscar((int) $novoPrincipal->id())?->principal(),
        ],
        "[$onde] atualizar para principal desmarca o anterior",
    );
    $casos++;

    $alterado = new Contato((int) $fixo->id(), $maria, TipoContato::Telefone, '6233335555', 'trabalho', true);
    $repositorio->atualizar($alterado);
    afirmarIgual(
        ['6233335555', 'trabalho', true],
        [
            $repositorio->buscar((int) $fixo->id())?->valor(),
            $repositorio->buscar((int) $fixo->id())?->descricao(),
            $repositorio->buscar((int) $fixo->id())?->principal(),
        ],
        "[$onde] a alteração fica gravada",
    );
    $casos++;

    afirmarIgual(
        false,
        $repositorio->atualizar(new Contato(999, $maria, TipoContato::Email, 'x@y.com', '', false)),
        "[$onde] atualizar de id ausente devolve false",
    );
    $casos++;
    afirmarIgual(5, count($repositorio->todos()), "[$onde] e atualizar de id ausente não cria ninguém");
    $casos++;

    $erro = capturar(static fn (): Contato => $repositorio->criar(
        new Contato(null, $maria, TipoContato::Email, 'maria@email.com', 'repetido', false),
    ));
    afirmar(
        "[$onde] criar contato repetido da mesma pessoa recusa em vez de duplicar",
        $erro instanceof PDOException,
        'recebi ' . $erro::class,
    );
    $casos++;

    afirmarIgual(true, $repositorio->remover((int) $outro->id()), "[$onde] remover de id existente devolve true");
    $casos++;
    afirmarIgual(null, $repositorio->buscar((int) $outro->id()), "[$onde] e o contato some");
    $casos++;
    afirmarIgual(false, $repositorio->remover((int) $outro->id()), "[$onde] remover repetido devolve false");
    $casos++;

    return $casos;
}
