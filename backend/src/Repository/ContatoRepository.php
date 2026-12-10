<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Contato;
use App\Domain\TipoContato;

/**
 * Contrato de persistência de contatos.
 *
 * Promessas além do CRUD: (1) por pessoa e tipo existe no máximo um contato
 * principal — gravar um novo principal desmarca o anterior na mesma operação;
 * (2) a trinca pessoa + tipo + valor é única; (3) remover uma pessoa remove os
 * seus contatos.
 */
interface ContatoRepository
{
    /**
     * @return Contato[]
     */
    public function todos(): array;

    /**
     * @return Contato[]
     */
    public function porPessoa(int $pessoaId): array;

    public function buscar(int $id): ?Contato;

    public function buscarDuplicado(int $pessoaId, TipoContato $tipo, string $valor): ?Contato;

    public function criar(Contato $contato): Contato;

    /**
     * @return bool true quando o registro existia e foi alterado
     */
    public function atualizar(Contato $contato): bool;

    /**
     * @return bool true quando o registro existia e foi removido
     */
    public function remover(int $id): bool;
}
