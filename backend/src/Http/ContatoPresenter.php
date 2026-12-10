<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Contato;

/**
 * Converte a entidade no contrato JSON da API.
 */
final class ContatoPresenter
{
    /**
     * @return array{id: int|null, pessoa_id: int, tipo: string, valor: string, descricao: string, principal: bool}
     */
    public static function toArray(Contato $contato): array
    {
        return [
            'id' => $contato->id(),
            'pessoa_id' => $contato->pessoaId(),
            'tipo' => $contato->tipo()->value,
            'valor' => $contato->valor(),
            'descricao' => $contato->descricao(),
            'principal' => $contato->principal(),
        ];
    }
}
