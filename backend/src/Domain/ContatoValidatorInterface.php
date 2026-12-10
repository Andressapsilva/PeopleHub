<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Contrato de validação de contatos usado pela camada de serviço.
 * Valida apenas o formato dos campos; a existência da pessoa e a duplicidade
 * dependem do banco e ficam no serviço.
 */
interface ContatoValidatorInterface
{
    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult;
}
