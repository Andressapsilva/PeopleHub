<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Tipos de contato aceitos. O valor do caso é o mesmo texto gravado no banco
 * (coluna contatos.tipo) e trafegado na API.
 */
enum TipoContato: string
{
    case Telefone = 'telefone';
    case Email = 'email';
}
